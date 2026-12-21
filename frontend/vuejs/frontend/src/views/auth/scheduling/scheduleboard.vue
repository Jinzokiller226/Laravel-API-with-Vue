<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { isAxiosError } from 'axios';
import Swal from 'sweetalert2';
import { useScheduleStore } from '@/stores/scheduleStore';
import { useUserStore } from '@/stores/userStore';
import { doctorsService } from '@/services/doctorService';
import { branchesService } from '@/services/branchService';
import type {
  Schedule,
  SchedulePayload,
  ScheduleStatus,
} from '@/types/schedule';
import type { Doctors } from '@/types/doctors';
import type { Branches } from '@/types/branches';

const scheduleStore = useScheduleStore();
const userStore = useUserStore();
const {
  schedules,
  loading,
  saving,
  error,
  currentYear,
  currentMonth,
  selectedDate,
  filters,
  schedulesByDate,
  selectedDateSchedules,
  statusCounts,
} = storeToRefs(scheduleStore);

const viewMode = ref<'calendar' | 'table'>('calendar');
const showModal = ref(false);
const editingId = ref<number | null>(null);
const formErrors = ref<Record<string, string[]>>({});

const doctors = ref<Doctors[]>([]);
const branches = ref<Branches[]>([]);

// Needs backend data from GET /api/user: user.role_id (1 = Admin), roles[] (e.g. ["Admin"]), and user.branch_id
// Needs backend data from GET /api/branches: [{ id, branch_name, ... }]
const userBranchId = computed(() => userStore.loggedUser?.branch_id ?? null);
const isAdmin = computed(
  () =>
    Number(userStore.loggedUser?.role_id) === 1 ||
    userStore.roles.some((r) => r.toLowerCase() === 'admin')
);
const availableBranches = computed(() => {
  if (isAdmin.value) return branches.value;
  if (userBranchId.value === null) return [];
  return branches.value.filter((b) => String(b.id) === String(userBranchId.value));
});

const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const monthNames = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
];

const statusOptions: { value: ScheduleStatus; label: string }[] = [
  { value: 'available', label: 'Available' },
  { value: 'booked', label: 'Booked' },
  { value: 'blocked', label: 'Blocked' },
  { value: 'cancelled', label: 'Cancelled' },
];

const defaultForm = (date = selectedDate.value): SchedulePayload => ({
  doctor_id: null,
  branch_id:
    isAdmin.value || userBranchId.value === null
      ? null
      : Number(userBranchId.value),
  schedule_date: date,
  start_time: '09:00',
  end_time: '17:00',
  status: 'available',
  notes: '',
  created_by: userStore.selectedUser?.id ?? null,
});

const form = ref<SchedulePayload>(defaultForm());

const monthLabel = computed(() => `${monthNames[currentMonth.value]} ${currentYear.value}`);

const todayKey = (() => {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
})();

interface CalendarDay {
  dateKey: string;
  dayNumber: number;
  isCurrentMonth: boolean;
  isToday: boolean;
  schedules: Schedule[];
}

const calendarWeeks = computed<CalendarDay[][]>(() => {
  const year = currentYear.value;
  const month = currentMonth.value;
  const firstDay = new Date(year, month, 1);
  const startOffset = firstDay.getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const daysInPrevMonth = new Date(year, month, 0).getDate();

  const days: CalendarDay[] = [];

  for (let i = startOffset - 1; i >= 0; i--) {
    const d = daysInPrevMonth - i;
    const prevDate = new Date(year, month - 1, d);
    const key = toDateKey(prevDate);
    days.push({
      dateKey: key,
      dayNumber: d,
      isCurrentMonth: false,
      isToday: key === todayKey,
      schedules: schedulesByDate.value[key] ?? [],
    });
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const curDate = new Date(year, month, d);
    const key = toDateKey(curDate);
    days.push({
      dateKey: key,
      dayNumber: d,
      isCurrentMonth: true,
      isToday: key === todayKey,
      schedules: schedulesByDate.value[key] ?? [],
    });
  }

  const remainder = days.length % 7;
  if (remainder !== 0) {
    const fill = 7 - remainder;
    for (let d = 1; d <= fill; d++) {
      const nextDate = new Date(year, month + 1, d);
      const key = toDateKey(nextDate);
      days.push({
        dateKey: key,
        dayNumber: d,
        isCurrentMonth: false,
        isToday: key === todayKey,
        schedules: schedulesByDate.value[key] ?? [],
      });
    }
  }

  const weeks: CalendarDay[][] = [];
  for (let i = 0; i < days.length; i += 7) {
    weeks.push(days.slice(i, i + 7));
  }
  return weeks;
});

function toDateKey(date: Date): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function formatReadableDate(dateKey: string): string {
  if (!dateKey) return '';
  const [y, m, d] = dateKey.split('-').map(Number);
  const dt = new Date(y, (m || 1) - 1, d || 1);
  return dt.toLocaleDateString(undefined, {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
}

function statusBadgeClass(status: ScheduleStatus): string {
  switch (status) {
    case 'available':
      return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';
    case 'booked':
      return 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border-indigo-500/30';
    case 'blocked':
      return 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30';
    case 'cancelled':
      return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30';
    default:
      return 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30';
  }
}

function statusDotClass(status: ScheduleStatus): string {
  switch (status) {
    case 'available':
      return 'bg-emerald-500';
    case 'booked':
      return 'bg-indigo-500';
    case 'blocked':
      return 'bg-amber-500';
    case 'cancelled':
      return 'bg-rose-500';
    default:
      return 'bg-slate-500';
  }
}

function statusLabel(status: ScheduleStatus): string {
  return statusOptions.find((s) => s.value === status)?.label ?? status;
}

function openCreateModal(dateKey = selectedDate.value) {
  editingId.value = null;
  formErrors.value = {};
  form.value = defaultForm(dateKey);
  showModal.value = true;
}

function openEditModal(item: Schedule) {
  editingId.value = item.id;
  formErrors.value = {};
  form.value = {
    doctor_id: item.doctor_id,
    branch_id: item.branch_id,
    schedule_date: item.schedule_date?.slice(0, 10) ?? selectedDate.value,
    start_time: item.start_time?.slice(0, 5) ?? '09:00',
    end_time: item.end_time?.slice(0, 5) ?? '17:00',
    status: item.status,
    notes: item.notes ?? '',
    created_by: item.created_by,
  };
  showModal.value = true;
}

function closeModal() {
  showModal.value = false;
  formErrors.value = {};
}

async function submitForm() {
  formErrors.value = {};
  try {
    if (editingId.value !== null) {
      await scheduleStore.updateSchedule(editingId.value, form.value);
      Swal.fire({
        title: 'Updated',
        text: 'Schedule updated successfully.',
        icon: 'success',
        timer: 1800,
        showConfirmButton: false,
      });
    } else {
      await scheduleStore.createSchedule(form.value);
      Swal.fire({
        title: 'Saved',
        text: 'Schedule created successfully.',
        icon: 'success',
        timer: 1800,
        showConfirmButton: false,
      });
    }
    closeModal();
  } catch (e) {
    if (isAxiosError(e) && e.response?.status === 422) {
      formErrors.value = e.response.data.errors ?? {};
    } else {
      Swal.fire({
        title: 'Request Failed',
        text: isAxiosError(e)
          ? (e.response?.data?.message ?? 'Could not save schedule. Verify the /api/schedules endpoint is available.')
          : 'Unexpected error while saving schedule.',
        icon: 'error',
      });
    }
  }
}

async function confirmDelete(item: Schedule) {
  const result = await Swal.fire({
    title: 'Delete schedule?',
    text: `Remove schedule for ${item.doctor_name || 'doctor'} on ${item.schedule_date}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e11d48',
    confirmButtonText: 'Delete',
  });
  if (!result.isConfirmed) return;

  try {
    await scheduleStore.deleteSchedule(item.id);
    Swal.fire({
      title: 'Deleted',
      text: 'Schedule removed.',
      icon: 'success',
      timer: 1500,
      showConfirmButton: false,
    });
  } catch (e) {
    Swal.fire({
      title: 'Delete Failed',
      text: isAxiosError(e)
        ? (e.response?.data?.message ?? 'Could not delete schedule.')
        : 'Unexpected error.',
      icon: 'error',
    });
  }
}

async function loadDropdowns() {
  const [dRes, bRes] = await Promise.allSettled([
    doctorsService.getAll(1, ''),
    branchesService.getAll(1, ''),
  ]);
  if (dRes.status === 'fulfilled') doctors.value = dRes.value.data ?? [];
  if (bRes.status === 'fulfilled') branches.value = bRes.value.data ?? [];
}

function handlePrevMonth() {
  scheduleStore.prevMonth();
  scheduleStore.fetchSchedules();
}

function handleNextMonth() {
  scheduleStore.nextMonth();
  scheduleStore.fetchSchedules();
}

function handleToday() {
  scheduleStore.goToToday();
  scheduleStore.fetchSchedules();
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => [filters.value.search, filters.value.status, filters.value.branch_id, filters.value.doctor_id],
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      scheduleStore.fetchSchedules();
    }, 300);
  }
);

watch(
  [isAdmin, userBranchId],
  ([admin, branchId]) => {
    if (!admin && branchId !== null) {
      filters.value.branch_id = Number(branchId);
    }
  },
  { immediate: true }
);

onMounted(() => {
  scheduleStore.fetchSchedules();
  loadDropdowns();
});
</script>

<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100">
          Schedule Board
        </h1>
        <p class="text-sm text-slate-600 dark:text-slate-400">
          Doctor shift &amp; availability calendar powered by <code class="text-xs px-1.5 py-0.5 rounded bg-white/50 dark:bg-slate-800/60 border border-white/60 dark:border-white/10">/api/schedules</code>
        </p>
      </div>

      <button
        type="button"
        @click="openCreateModal(selectedDate)"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600/90 hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/20 backdrop-blur-md transition cursor-pointer"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        New Schedule
      </button>
    </div>

    <!-- Status Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total (Month)</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ schedules.length }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-emerald-600 dark:text-emerald-300">Available</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.available }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-indigo-600 dark:text-indigo-300">Booked</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.booked }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-amber-600 dark:text-amber-300">Blocked</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.blocked }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-rose-600 dark:text-rose-300">Cancelled</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.cancelled }}</p>
      </div>
    </div>

    <!-- Toolbar: Month Nav + Filters + View Toggle -->
    <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
      <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <!-- Month Switcher -->
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="handlePrevMonth"
            class="p-2 rounded-xl border border-white/60 dark:border-white/10 bg-white/50 dark:bg-slate-800/60 hover:bg-white/80 dark:hover:bg-slate-700/70 text-slate-700 dark:text-slate-200 transition cursor-pointer"
            title="Previous Month"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>

          <h2 class="min-w-[155px] text-center text-base font-semibold text-slate-800 dark:text-slate-100">
            {{ monthLabel }}
          </h2>

          <button
            type="button"
            @click="handleNextMonth"
            class="p-2 rounded-xl border border-white/60 dark:border-white/10 bg-white/50 dark:bg-slate-800/60 hover:bg-white/80 dark:hover:bg-slate-700/70 text-slate-700 dark:text-slate-200 transition cursor-pointer"
            title="Next Month"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>

          <button
            type="button"
            @click="handleToday"
            class="ml-1 px-3 py-1.5 rounded-xl border border-white/60 dark:border-white/10 bg-white/50 dark:bg-slate-800/60 hover:bg-white/80 dark:hover:bg-slate-700/70 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer"
          >
            Today
          </button>
        </div>

        <!-- Filters & Toggle -->
        <div class="flex flex-wrap items-center gap-2">
          <input
            v-model="filters.search"
            type="text"
            placeholder="Search"
            class="w-full sm:w-48 rounded-xl border border-white/70 dark:border-white/15 bg-white/60 dark:bg-slate-900/60 px-3 py-1.5 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-indigo-400 outline-none transition"
          />

          <select
            v-model="filters.status"
            class="w-full sm:w-48 rounded-xl border border-white/70 dark:border-white/15 bg-white/60 dark:bg-slate-900/60 px-3 py-1.5 text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-400 outline-none transition"
          >
            <option value="">All Status</option>
            <option v-for="s in statusOptions" :key="s.value" :value="s.value">
              {{ s.label }}
            </option>
          </select>

          <!--
            Branch filter is scoped to userStore.loggedUser.branch_id when user is not Admin.
            Required backend data:
            - GET /api/user: { roles: string[], user: { role_id: number, branch_id: number | string } }
            - GET /api/branches: { data: Array<{ id: number, branch_name: string }> }
            - GET /api/schedules: should accept ?branch_id=<id> and enforce branch scoping server-side for non-Admin users
          -->
          <select
            v-if="availableBranches.length"
            v-model="filters.branch_id"
            :disabled="!isAdmin"
            class="w-full sm:w-48 rounded-xl border border-white/70 dark:border-white/15 bg-white/60 dark:bg-slate-900/60 px-3 py-1.5 text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-400 outline-none transition disabled:opacity-70 disabled:cursor-not-allowed"
          >
            <option v-if="isAdmin" value="">All Branches</option>
            <option v-for="b in availableBranches" :key="b.id" :value="b.id">
              {{ b.branch_name }}
            </option>
          </select>

          <select
            v-if="doctors.length"
            v-model="filters.doctor_id"
            class="rounded-xl border border-white/70 dark:border-white/15 bg-white/60 dark:bg-slate-900/60 px-3 py-1.5 text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-400 outline-none transition"
          >
            <option value="">All Doctors</option>
            <option v-for="d in doctors" :key="d.id" :value="d.id">
              {{ d.doctor_name }}
            </option>
          </select>

          <!-- View Switcher -->
          <div class="inline-flex rounded-xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-800/50 p-0.5">
            <button
              type="button"
              @click="viewMode = 'calendar'"
              :class="[
                'px-3 py-1 text-xs font-semibold rounded-lg transition cursor-pointer',
                viewMode === 'calendar'
                  ? 'bg-indigo-600 text-white shadow-sm'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
              ]"
            >
              Calendar
            </button>
            <button
              type="button"
              @click="viewMode = 'table'"
              :class="[
                'px-3 py-1 text-xs font-semibold rounded-lg transition cursor-pointer',
                viewMode === 'table'
                  ? 'bg-indigo-600 text-white shadow-sm'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
              ]"
            >
              Table
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Error Banner -->
    <!-- <div
      v-if="error"
      class="flex items-center justify-between gap-3 rounded-2xl border border-amber-400/40 bg-amber-500/10 backdrop-blur-xl px-4 py-3 text-sm text-amber-800 dark:text-amber-200"
    >
      <span>{{ error }}</span>
      <button
        type="button"
        @click="scheduleStore.fetchSchedules()"
        class="shrink-0 rounded-lg border border-amber-500/40 px-3 py-1 text-xs font-semibold hover:bg-amber-500/20 transition cursor-pointer"
      >
        Retry
      </button>
    </div> -->

    <!-- CALENDAR TABLE VIEW -->
    <div v-if="viewMode === 'calendar'" class="grid grid-cols-1 xl:grid-cols-4 gap-4">
      <div class="xl:col-span-3 rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full table-fixed border-collapse min-w-[680px]">
            <thead>
              <tr class="border-b border-white/60 dark:border-white/10 bg-white/30 dark:bg-slate-800/40">
                <th
                  v-for="day in weekDays"
                  :key="day"
                  class="py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300"
                >
                  {{ day }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(week, wIdx) in calendarWeeks"
                :key="wIdx"
                class="border-b last:border-b-0 border-white/50 dark:border-white/10"
              >
                <td
                  v-for="cell in week"
                  :key="cell.dateKey"
                  @click="scheduleStore.setSelectedDate(cell.dateKey)"
                  :class="[
                    'group relative h-28 align-top p-1.5 border-r last:border-r-0 border-white/50 dark:border-white/10 cursor-pointer transition',
                    cell.isCurrentMonth
                      ? 'bg-transparent hover:bg-white/35 dark:hover:bg-white/5'
                      : 'bg-slate-200/25 dark:bg-slate-950/30 opacity-60 hover:opacity-85',
                    selectedDate === cell.dateKey
                      ? 'ring-2 ring-inset ring-indigo-500/70 bg-indigo-500/10 dark:bg-indigo-500/15'
                      : '',
                  ]"
                >
                  <div class="flex items-center justify-between mb-1">
                    <span
                      :class="[
                        'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold',
                        cell.isToday
                          ? 'bg-indigo-600 text-white shadow-sm'
                          : 'text-slate-700 dark:text-slate-200',
                      ]"
                    >
                      {{ cell.dayNumber }}
                    </span>
                    <button
                      type="button"
                      @click.stop="openCreateModal(cell.dateKey)"
                      class="opacity-0 group-hover:opacity-100 inline-flex h-5 w-5 items-center justify-center rounded-md bg-indigo-600/80 text-white hover:bg-indigo-700 transition cursor-pointer"
                      :title="`Add schedule on ${cell.dateKey}`"
                    >
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                      </svg>
                    </button>
                  </div>

                  <div class="space-y-1">
                    <button
                      v-for="item in cell.schedules.slice(0, 3)"
                      :key="item.id"
                      type="button"
                      @click.stop="openEditModal(item)"
                      :class="[
                        'w-full flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-left text-[11px] font-medium truncate transition hover:brightness-95 cursor-pointer',
                        statusBadgeClass(item.status),
                      ]"
                    >
                      <span :class="['h-1.5 w-1.5 shrink-0 rounded-full', statusDotClass(item.status)]"></span>
                      <span class="shrink-0 opacity-80">{{ item.start_time }}</span>
                      <span class="truncate">{{ item.doctor_name || item.branch_name || statusLabel(item.status) }}</span>
                    </button>
                    <p
                      v-if="cell.schedules.length > 3"
                      class="px-1 text-[10px] font-semibold text-indigo-600 dark:text-indigo-300"
                    >
                      +{{ cell.schedules.length - 3 }} more
                    </p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div
          v-if="loading"
          class="border-t border-white/50 dark:border-white/10 py-2 text-center text-xs text-slate-500 dark:text-slate-400"
        >
          Loading schedules...
        </div>
      </div>

      <!-- Selected Day Panel -->
      <aside class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-4 shadow-sm flex flex-col">
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-white/50 dark:border-white/10">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">
              Selected Day
            </p>
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
              {{ formatReadableDate(selectedDate) }}
            </h3>
          </div>
          <!-- <button
            type="button"
            @click="openCreateModal(selectedDate)"
            class="shrink-0 rounded-lg bg-indigo-600/90 hover:bg-indigo-700 px-2.5 py-1 text-xs font-semibold text-white transition cursor-pointer"
          >
            + Add
          </button> -->
        </div>

        <div class="mt-3 space-y-2.5 flex-1 overflow-y-auto max-h-[520px] pr-0.5">
          <div
            v-if="!selectedDateSchedules.length"
            class="py-10 text-center text-sm text-slate-500 dark:text-slate-400"
          >
            No schedules added for this date.
          </div>

          <div
            v-for="item in selectedDateSchedules"
            :key="item.id"
            class="rounded-xl border border-white/60 dark:border-white/10 bg-white/50 dark:bg-slate-800/55 p-3 space-y-2 transition hover:bg-white/75 dark:hover:bg-slate-800/75"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                  {{ item.start_time }} – {{ item.end_time }}
                </p>
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">
                  {{ item.doctor_name || 'Unassigned Doctor' }}
                </p>
              </div>
              <span
                :class="[
                  'shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                  statusBadgeClass(item.status),
                ]"
              >
                {{ statusLabel(item.status) }}
              </span>
            </div>

            <div class="text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
              <p v-if="item.branch_name"><span class="opacity-70">Branch:</span> {{ item.branch_name }}</p>
              <p v-if="item.notes" class="italic opacity-80 line-clamp-2">{{ item.notes }}</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1 border-t border-white/40 dark:border-white/10">
              <button
                type="button"
                @click="openEditModal(item)"
                class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline cursor-pointer"
              >
                Edit
              </button>
              <button
                type="button"
                @click="confirmDelete(item)"
                class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer"
              >
                Delete
              </button>
            </div>
          </div>
        </div>
      </aside>
    </div>

    <!-- TABLE VIEW -->
    <div
      v-else
      class="rounded-2xl border border-default bg-neutral-primary-soft backdrop-blur-xl shadow-sm overflow-hidden"
    >
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left text-body">
          <thead class="text-xs uppercase bg-neutral-secondary-medium text-heading border-b border-default">
            <tr>
              <th class="px-4 py-3">Date</th>
              <th class="px-4 py-3">Time Slot</th>
              <th class="px-4 py-3">Doctor</th>
              <th class="px-4 py-3">Branch</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3">Notes</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="px-4 py-10 text-center text-sm text-body-subtle">
                Loading schedules...
              </td>
            </tr>
            <tr v-else-if="!schedules.length">
              <td colspan="7" class="px-4 py-10 text-center text-sm text-body-subtle">
                No schedules found for {{ monthLabel }}.
              </td>
            </tr>
            <tr
              v-for="item in schedules"
              :key="item.id"
              class="border-b last:border-b-0 border-default hover:bg-neutral-tertiary-soft transition"
            >
              <td class="px-4 py-3 font-medium text-heading whitespace-nowrap">
                {{ item.schedule_date }}
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                {{ item.start_time }} – {{ item.end_time }}
              </td>
              <td class="px-4 py-3">{{ item.doctor_name || '—' }}</td>
              <td class="px-4 py-3">{{ item.branch_name || '—' }}</td>
              <td class="px-4 py-3">
                <span
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                    statusBadgeClass(item.status),
                  ]"
                >
                  <span :class="['h-1.5 w-1.5 rounded-full', statusDotClass(item.status)]"></span>
                  {{ statusLabel(item.status) }}
                </span>
              </td>
              <td class="px-4 py-3 max-w-xs truncate">{{ item.notes || '—' }}</td>
              <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                <button
                  type="button"
                  @click="openEditModal(item)"
                  class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline cursor-pointer"
                >
                  Edit
                </button>
                <button
                  type="button"
                  @click="confirmDelete(item)"
                  class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer"
                >
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <Teleport to="body">
      <div
        v-if="showModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-sm"
        @click.self="closeModal"
      >
        <div class="w-full max-w-lg rounded-2xl border border-white/60 dark:border-white/15 bg-white/85 dark:bg-slate-900/90 backdrop-blur-2xl shadow-2xl p-6">
          <div class="flex items-center justify-between pb-3 border-b border-slate-200/70 dark:border-white/10">
            <h3 class="text-lg font-bold text-slate-800 dark:text-slate-100">
              {{ editingId !== null ? 'Edit Schedule' : 'New Schedule' }}
            </h3>
            <button
              type="button"
              @click="closeModal"
              class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-200/60 dark:hover:bg-white/10 transition cursor-pointer"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <form class="mt-4 space-y-3.5" @submit.prevent="submitForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Date</label>
                <input
                  v-model="form.schedule_date"
                  type="date"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                />
                <p v-if="formErrors.schedule_date" class="mt-1 text-xs text-rose-500">{{ formErrors.schedule_date[0] }}</p>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status</label>
                <select
                  v-model="form.status"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                >
                  <option v-for="s in statusOptions" :key="s.value" :value="s.value">
                    {{ s.label }}
                  </option>
                </select>
                <p v-if="formErrors.status" class="mt-1 text-xs text-rose-500">{{ formErrors.status[0] }}</p>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Start Time</label>
                <input
                  v-model="form.start_time"
                  type="time"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                />
                <p v-if="formErrors.start_time" class="mt-1 text-xs text-rose-500">{{ formErrors.start_time[0] }}</p>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">End Time</label>
                <input
                  v-model="form.end_time"
                  type="time"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                />
                <p v-if="formErrors.end_time" class="mt-1 text-xs text-rose-500">{{ formErrors.end_time[0] }}</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Doctor</label>
                <select
                  v-model="form.doctor_id"
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                >
                  <option :value="null">Select doctor</option>
                  <option v-for="d in doctors" :key="d.id" :value="d.id">
                    {{ d.doctor_name }}
                  </option>
                </select>
                <p v-if="formErrors.doctor_id" class="mt-1 text-xs text-rose-500">{{ formErrors.doctor_id[0] }}</p>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Branch</label>
                <select
                  v-model="form.branch_id"
                  :disabled="!isAdmin"
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400 disabled:opacity-70 disabled:cursor-not-allowed"
                >
                  <option v-if="isAdmin" :value="null">Select branch</option>
                  <option v-for="b in availableBranches" :key="b.id" :value="b.id">
                    {{ b.branch_name }}
                  </option>
                </select>
                <p v-if="formErrors.branch_id" class="mt-1 text-xs text-rose-500">{{ formErrors.branch_id[0] }}</p>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Notes</label>
              <textarea
                v-model="form.notes"
                rows="3"
                placeholder="Optional schedule notes..."
                class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
              ></textarea>
              <p v-if="formErrors.notes" class="mt-1 text-xs text-rose-500">{{ formErrors.notes[0] }}</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
              <button
                type="button"
                @click="closeModal"
                class="rounded-xl border border-slate-300 dark:border-white/15 bg-white/60 dark:bg-slate-800/60 hover:bg-white/90 dark:hover:bg-slate-700/70 px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 px-4 py-2 text-sm font-semibold text-white shadow-md transition cursor-pointer"
              >
                {{ saving ? 'Saving...' : editingId !== null ? 'Update Schedule' : 'Create Schedule' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>
