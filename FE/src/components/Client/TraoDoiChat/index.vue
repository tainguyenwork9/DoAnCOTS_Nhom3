<template>
  <section class="vds-chat-page">
    <h1 class="vds-page-h1 mb-3">Trao đổi</h1>
    <div class="vds-chat-shell vds-card">
      <aside class="vds-chat-sidebar">
        <div class="vds-chat-side-head">Hội thoại ({{ conversations.length }})</div>
        <div class="vds-chat-conv-list">
          <button
            v-for="item in conversations"
            :key="item.id"
            type="button"
            class="vds-conv-btn"
            :class="{ active: String(selected?.id) === String(item.id) }"
            @click="selectConversation(item)"
          >
            <strong class="vds-tabular">{{ item.ma_don }}</strong>
            <span>{{ item.xe?.hang_xe }} {{ item.xe?.dong_xe }}</span>
          </button>
          <div v-if="!conversations.length" class="p-3 text-muted small">
            Chưa có hội thoại nào.
          </div>
        </div>
      </aside>

      <div class="vds-chat-main">
        <div class="vds-chat-messages">
          <StateBox v-if="!selected" variant="empty" title="Chọn một hội thoại" description="Chọn đơn thuê bên trái để xem lịch sử tin nhắn." />
          <template v-else>
            <div v-for="message in messages" :key="message.id" class="vds-msg-bubble">
              <div class="vds-msg-head">
                <strong>{{ message.nguoi_gui?.ten || 'Người dùng' }}</strong>
                <small class="vds-tabular">{{ formatDate(message.created_at) }}</small>
              </div>
              <p class="vds-msg-body">{{ message.noi_dung }}</p>
              <img
                v-if="message.duong_dan_anh"
                :src="message.duong_dan_anh"
                alt="Ảnh đính kèm"
                class="vds-msg-img"
              />
            </div>
          </template>
        </div>

        <form class="vds-chat-composer" @submit.prevent="sendMessage">
          <textarea
            v-model="draft"
            class="vds-input w-100"
            rows="2"
            placeholder="Nhập tin nhắn..."
            :disabled="!selected"
          />
          <div class="vds-composer-bar">
            <ChonAnh ref="imagePicker" compact placeholder="Đính kèm ảnh" :disabled="!selected" @change="setImage" />
            <button type="submit" class="vds-btn-primary" :disabled="!selected">
              <Send :size="15" />
              <span>Gửi tin nhắn</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>

<script>
import { Send } from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import ChonAnh from '../../Shared/ChonAnh.vue'
import { formatDateTime } from '../../../utils/vehicleHelpers'

export default {
  name: 'TraoDoiChat',
  components: { ChonAnh, Send, StateBox },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return { conversations: [], messages: [], selected: null, draft: '', image: null }
  },
  async mounted() {
    await this.loadConversations()
    if (this.$route.query.don_id) {
      const targetId = String(this.$route.query.don_id)
      const matched = this.conversations.find((c) => String(c.id) === targetId)
      this.selectConversation(matched || { id: Number(targetId) || targetId, ma_don: `Đơn #${targetId}` })
    }
  },
  beforeUnmount() {
    if (this.selected) window.vdsEcho?.leave(`don-dat-xe.${this.selected.id}.tin-nhan`)
  },
  methods: {
    formatDate(val) {
      return formatDateTime(val)
    },
    async loadConversations() {
      try {
        const { data } = await api.get('/chat')
        this.conversations = data.data?.data || data.data || []
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async selectConversation(item) {
      if (this.selected && this.selected.id !== item.id) {
        window.vdsEcho?.leave(`don-dat-xe.${this.selected.id}.tin-nhan`)
      }
      this.selected = item
      try {
        const { data } = await api.get(`/don-dat-xe/${item.id}/tin-nhan`)
        this.messages = data.data?.data || data.data || []
        this.connectRealtime()?.private(`don-dat-xe.${item.id}.tin-nhan`)
          .listen('.tin-nhan.moi', (event) => {
            const incoming = event?.tin_nhan || event?.data || event
            if (incoming && !this.messages.some((m) => String(m.id) === String(incoming.id))) {
              this.messages.push(incoming)
            }
          })
      } catch (error) {
        this.handleApiError(error)
      }
    },
    setImage(event) {
      const file = event.target.files?.[0]
      if (file && file.size > 5 * 1024 * 1024) {
        event.target.value = ''
        return this.toastError('Ảnh không đúng định dạng hoặc vượt quá 5MB')
      }
      this.image = file || null
    },
    async sendMessage() {
      if (!this.selected || (!this.draft.trim() && !this.image)) return
      const payload = new FormData()
      payload.append('don_dat_xe_id', this.selected.id)
      payload.append('noi_dung', this.draft)
      if (this.image) payload.append('anh', this.image)
      try {
        const { data } = await api.post(`/don-dat-xe/${this.selected.id}/tin-nhan`, payload)
        if (data.data && !this.messages.some((m) => String(m.id) === String(data.data.id))) {
          this.messages.push(data.data)
        }
        this.draft = ''
        this.image = null
        this.$refs.imagePicker?.reset()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-chat-page {
  max-width: 1120px;
  margin: 0 auto;
}

.vds-chat-shell {
  display: grid;
  grid-template-columns: 300px 1fr;
  min-height: 560px;
  overflow: hidden;
}

.vds-chat-sidebar {
  border-right: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
}

.vds-chat-side-head {
  padding: 16px 16px;
  border-bottom: 1px solid var(--vds-border);
  font-size: 13px;
  font-weight: 500;
}

.vds-chat-conv-list {
  flex: 1;
  overflow-y: auto;
}

.vds-conv-btn {
  width: 100%;
  text-align: left;
  padding: 12px 16px;
  border: none;
  border-bottom: 1px solid var(--vds-border);
  background: transparent;
  display: flex;
  flex-direction: column;
  gap: 2px;
  cursor: pointer;
}

.vds-conv-btn.active {
  background: var(--vds-primary-soft);
  color: var(--vds-primary);
}

.vds-conv-btn span {
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-chat-main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.vds-chat-messages {
  flex: 1;
  padding: 16px;
  overflow-y: auto;
  max-height: 430px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-msg-bubble {
  padding: 10px 16px;
  border-radius: 10px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
}

.vds-msg-head {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  margin-bottom: 4px;
}

.vds-msg-head small {
  color: var(--vds-text-secondary);
}

.vds-msg-body {
  margin: 0;
  font-size: 14px;
}

.vds-msg-img {
  max-height: 220px;
  border-radius: 8px;
  margin-top: 8px;
}

.vds-chat-composer {
  padding: 12px 16px;
  border-top: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vds-composer-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.vds-file-input {
  flex: 1 1 180px;
  min-width: 0;
  max-width: 100%;
  padding: 4px 8px;
}

@media (max-width: 767px) {
  .vds-chat-shell {
    grid-template-columns: 1fr;
  }

  .vds-chat-sidebar {
    border-right: none;
    border-bottom: 1px solid var(--vds-border);
    max-height: 180px;
  }
}
</style>
