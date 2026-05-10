<!--
  ==========================================================================
  NotificationBell — Bell Icon di Topbar
  ==========================================================================

  Menampilkan bell icon dengan badge unread count.
  Klik untuk dropdown preview 5 notifikasi terbaru.
  Polling unread count setiap 60 detik.
-->

<template>
  <div class="relative" ref="bellRef">
    <!-- Bell Button -->
    <button
      @click="toggleDropdown"
      class="relative w-10 h-10 rounded-xl flex items-center justify-center text-surface-500 hover:text-surface-700 dark:text-surface-400 dark:hover:text-surface-200 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors"
    >
      <i class="pi pi-bell text-lg" />
      <!-- Badge -->
      <span
        v-if="unreadCount > 0"
        class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <!-- Dropdown -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 scale-95 -translate-y-1"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 -translate-y-1"
    >
      <div
        v-if="dropdownOpen"
        class="absolute right-0 top-12 w-80 bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 shadow-xl z-50 overflow-hidden"
      >
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-surface-100 dark:border-surface-800">
          <h4 class="text-sm font-semibold text-surface-800 dark:text-surface-100">Notifikasi</h4>
          <button
            v-if="unreadCount > 0"
            @click="markAllRead"
            class="text-xs text-teal-600 dark:text-teal-400 hover:underline"
          >
            Tandai semua dibaca
          </button>
        </div>

        <!-- Notification List -->
        <div class="max-h-80 overflow-y-auto">
          <div v-if="notifications.length === 0" class="py-8 text-center text-sm text-surface-400">
            Tidak ada notifikasi.
          </div>

          <div
            v-for="notif in notifications"
            :key="notif.id"
            @click="onClickNotification(notif)"
            class="flex items-start gap-3 px-4 py-3 hover:bg-surface-50 dark:hover:bg-surface-800 cursor-pointer transition-colors"
            :class="{ 'bg-teal-50/50 dark:bg-teal-500/5': !notif.read_at }"
          >
            <!-- Type Icon -->
            <div
              class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
              :class="getTypeStyle(notif.type).bg"
            >
              <i :class="[getTypeStyle(notif.type).icon, getTypeStyle(notif.type).color]" class="text-sm" />
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100 leading-tight"
                :class="{ 'font-semibold': !notif.read_at }">
                {{ notif.title }}
              </p>
              <p class="text-xs text-surface-400 mt-0.5 line-clamp-2">{{ notif.body }}</p>
              <p class="text-[10px] text-surface-400 mt-1">{{ timeAgo(notif.created_at) }}</p>
            </div>

            <!-- Unread dot -->
            <div v-if="!notif.read_at" class="w-2 h-2 rounded-full bg-teal-500 shrink-0 mt-2" />
          </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-surface-100 dark:border-surface-800 px-4 py-2.5">
          <button
            @click="goToNotifications"
            class="w-full text-center text-xs text-teal-600 dark:text-teal-400 hover:underline font-medium"
          >
            Lihat semua notifikasi →
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { notificationApi } from '@/api/notification';

const router = useRouter();

const bellRef = ref(null);
const dropdownOpen = ref(false);
const unreadCount = ref(0);
const notifications = ref([]);
let pollInterval = null;

// ==================== LIFECYCLE ====================

onMounted(() => {
    fetchUnreadCount();
    // Polling setiap 60 detik
    pollInterval = setInterval(fetchUnreadCount, 60000);
    document.addEventListener('click', onClickOutside);
});

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
    document.removeEventListener('click', onClickOutside);
});

// ==================== METHODS ====================

async function fetchUnreadCount() {
    try {
        const { data } = await notificationApi.unreadCount();
        unreadCount.value = data.data.count;
    } catch {
        // Ignore silently
    }
}

async function fetchNotifications() {
    try {
        const { data } = await notificationApi.index({ per_page: 5 });
        notifications.value = data.data || [];
    } catch {
        // Ignore
    }
}

function toggleDropdown() {
    dropdownOpen.value = !dropdownOpen.value;
    if (dropdownOpen.value) {
        fetchNotifications();
    }
}

function onClickOutside(e) {
    if (bellRef.value && !bellRef.value.contains(e.target)) {
        dropdownOpen.value = false;
    }
}

async function onClickNotification(notif) {
    if (!notif.read_at) {
        try {
            await notificationApi.markAsRead(notif.id);
            notif.read_at = new Date().toISOString();
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        } catch {
            // Ignore
        }
    }
}

async function markAllRead() {
    try {
        await notificationApi.markAllAsRead();
        unreadCount.value = 0;
        notifications.value.forEach(n => {
            n.read_at = n.read_at || new Date().toISOString();
        });
    } catch {
        // Ignore
    }
}

function goToNotifications() {
    dropdownOpen.value = false;
    router.push({ name: 'notifications' });
}

// ==================== HELPERS ====================

function getTypeStyle(type) {
    switch (type) {
        case 'budget_alert':
            return { icon: 'pi pi-exclamation-triangle', color: 'text-amber-500', bg: 'bg-amber-50 dark:bg-amber-500/10' };
        case 'bill_reminder':
            return { icon: 'pi pi-bell', color: 'text-blue-500', bg: 'bg-blue-50 dark:bg-blue-500/10' };
        case 'monthly_summary':
            return { icon: 'pi pi-chart-bar', color: 'text-teal-500', bg: 'bg-teal-50 dark:bg-teal-500/10' };
        default:
            return { icon: 'pi pi-info-circle', color: 'text-surface-400', bg: 'bg-surface-100 dark:bg-surface-800' };
    }
}

function timeAgo(dateStr) {
    if (!dateStr) return '';
    const now = new Date();
    const date = new Date(dateStr);
    const diff = Math.floor((now - date) / 1000);

    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    if (diff < 604800) return `${Math.floor(diff / 86400)} hari lalu`;
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
