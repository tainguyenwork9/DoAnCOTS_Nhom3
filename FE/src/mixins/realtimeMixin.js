import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

const apiUrl = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api'

const sharedState = {
  status: 'connecting',
  lastSyncedAt: null,
  reconnectAttempt: 0,
  token: null,
  timer: null,
  listeners: new Set(),
}

function notifyListeners() {
  sharedState.listeners.forEach((cb) => {
    try {
      cb({
        status: sharedState.status,
        lastSyncedAt: sharedState.lastSyncedAt,
        reconnectAttempt: sharedState.reconnectAttempt,
      })
    } catch (_) {
      // ignore unmounted listeners
    }
  })
}

export default {
  data() {
    return {
      realtimeConnection: sharedState.status,
      realtimeStatus: sharedState.status,
      lastSyncedAt: sharedState.lastSyncedAt,
      reconnectAttempt: sharedState.reconnectAttempt,
      _realtimeListener: null,
    }
  },
  computed: {
    isRealtimeConnected() {
      return this.realtimeStatus === 'connected'
    },
    isRealtimeStale() {
      return this.realtimeStatus === 'disconnected' || this.realtimeStatus === 'reconnecting'
    },
  },
  mounted() {
    this._realtimeListener = ({ status, lastSyncedAt, reconnectAttempt }) => {
      this.realtimeConnection = status
      this.realtimeStatus = status
      this.lastSyncedAt = lastSyncedAt
      this.reconnectAttempt = reconnectAttempt
    }
    sharedState.listeners.add(this._realtimeListener)
  },
  beforeUnmount() {
    if (this._realtimeListener) {
      sharedState.listeners.delete(this._realtimeListener)
    }
    // Chỉ gỡ listener của component này; kênh dùng chung (thông báo, trạng thái xe) vẫn giữ kết nối.
    ;(this._realtimeSubs || []).forEach(({ channel, event, callback }) => {
      try {
        channel.stopListening(event, callback)
      } catch (_) {
        // ignore
      }
    })
    this._realtimeSubs = []
  },
  methods: {
    listenRealtime(channelName, event, callback, { isPrivate = false } = {}) {
      const echo = this.connectRealtime()
      if (!echo) return
      const channel = isPrivate ? echo.private(channelName) : echo.channel(channelName)
      channel.listen(event, callback)
      this._realtimeSubs = [...(this._realtimeSubs || []), { channel, event, callback }]
    },
    // Cập nhật vị trí GPS của một xe trong this.vehicles từ sự kiện xe.vi-tri (lệnh vds:xe-chay)
    updateVehiclePosition(event) {
      const xe = (this.vehicles || []).find((v) => String(v.id) === String(event?.xe_id))
      if (!xe) return
      Object.assign(xe, {
        vi_do: event.vi_do,
        kinh_do: event.kinh_do,
        huong_di_chuyen: event.huong_di_chuyen,
        toc_do: event.toc_do,
        updated_at: event.updated_at,
        chu_ky_ms: event.chu_ky_ms,
      })
    },
    listenMyBookings(callback) {
      const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
      if (user?.id) this.listenRealtime(`nguoi-dung.${user.id}`, '.don.trang-thai', callback, { isPrivate: true })
    },
    markSyncedNow() {
      sharedState.lastSyncedAt = new Date().toISOString()
      notifyListeners()
    },
    scheduleReconnect() {
      if (sharedState.timer || !window.vdsEcho) return
      const delay = Math.min(30000, 1000 * (2 ** sharedState.reconnectAttempt))
      sharedState.reconnectAttempt += 1
      sharedState.status = 'reconnecting'
      notifyListeners()

      sharedState.timer = setTimeout(() => {
        sharedState.timer = null
        try {
          window.vdsEcho?.connector?.pusher?.connect()
        } catch (_) {
          this.scheduleReconnect()
        }
      }, delay)
    },
    connectRealtime() {
      if (typeof window === 'undefined') return null
      const token = localStorage.getItem('vds_token') || null
      if (window.vdsEcho && sharedState.token === token) {
        this.realtimeStatus = sharedState.status
        this.lastSyncedAt = sharedState.lastSyncedAt
        return window.vdsEcho
      }
      if (window.vdsEcho) {
        try {
          window.vdsEcho.disconnect()
        } catch (_) {
          // ignore disconnect errors
        }
        window.vdsEcho = null
      }

      window.Pusher = Pusher
      sharedState.token = token
      const scheme = import.meta.env.VITE_REVERB_SCHEME || 'http'
      const port = Number(import.meta.env.VITE_REVERB_PORT || 8080)

      sharedState.status = 'connecting'
      notifyListeners()

      const echo = new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_REVERB_APP_KEY || 'vds-key',
        cluster: import.meta.env.VITE_REVERB_CLUSTER || 'mt1',
        wsHost: import.meta.env.VITE_REVERB_HOST || '127.0.0.1',
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: `${apiUrl.replace(/\/$/, '')}/broadcasting/auth`,
        auth: {
          headers: {
            Accept: 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
          },
        },
      })

      const pusher = echo.connector.pusher
      pusher.connection.bind('state_change', ({ previous, current }) => {
        if (current === 'connected') {
          if (sharedState.timer) {
            clearTimeout(sharedState.timer)
            sharedState.timer = null
          }
          sharedState.status = 'connected'
          sharedState.reconnectAttempt = 0
          sharedState.lastSyncedAt = new Date().toISOString()
          notifyListeners()
          if (previous && previous !== 'initialized') {
            this.onRealtimeReconnect?.()
          }
        } else if (current === 'connecting') {
          sharedState.status = sharedState.reconnectAttempt > 0 ? 'reconnecting' : 'connecting'
          notifyListeners()
        } else if (current === 'unavailable' || current === 'disconnected' || current === 'failed') {
          sharedState.status = 'disconnected'
          notifyListeners()
          this.scheduleReconnect()
        }
      })

      window.vdsEcho = echo
      return echo
    },
    playNotificationSound() {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext
      if (!AudioContextClass) return

      const context = new AudioContextClass()
      const oscillator = context.createOscillator()
      const gain = context.createGain()
      oscillator.type = 'sine'
      oscillator.frequency.value = 880
      gain.gain.setValueAtTime(0.12, context.currentTime)
      gain.gain.exponentialRampToValueAtTime(0.001, context.currentTime + 0.3)
      oscillator.connect(gain)
      gain.connect(context.destination)
      oscillator.start()
      oscillator.stop(context.currentTime + 0.3)
      oscillator.onended = () => context.close()
    },
    disconnectRealtime() {
      if (sharedState.timer) {
        clearTimeout(sharedState.timer)
        sharedState.timer = null
      }
      if (window.vdsEcho) {
        window.vdsEcho.disconnect()
        window.vdsEcho = null
      }
      sharedState.status = 'disconnected'
      notifyListeners()
    },
  },
}
