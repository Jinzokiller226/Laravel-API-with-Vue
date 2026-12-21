import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { scheduleService } from '@/services/scheduleService';
import type {
  Schedule,
  ScheduleFilters,
  SchedulePayload,
  ScheduleStatus,
} from '@/types/schedule';

function formatDateKey(date: Date): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export const useScheduleStore = defineStore('schedule', () => {
  const today = new Date();

  const schedules = ref<Schedule[]>([]);
  const loading = ref(false);
  const saving = ref(false);
  const error = ref<string | null>(null);

  const currentYear = ref(today.getFullYear());
  const currentMonth = ref(today.getMonth()); // 0-indexed (0 = Jan)
  const selectedDate = ref<string>(formatDateKey(today));

  const filters = ref<ScheduleFilters>({
    search: '',
    status: '',
    doctor_id: '',
    branch_id: '',
    per_page: 200,
  });

  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 200,
    total: 0,
  });

  const schedulesByDate = computed<Record<string, Schedule[]>>(() => {
    const map: Record<string, Schedule[]> = {};
    for (const item of schedules.value) {
      const key = item.schedule_date?.slice(0, 10);
      if (!key) continue;
      if (!map[key]) map[key] = [];
      map[key].push(item);
    }
    return map;
  });

  const selectedDateSchedules = computed<Schedule[]>(() => {
    return schedulesByDate.value[selectedDate.value] ?? [];
  });

  const statusCounts = computed<Record<ScheduleStatus, number>>(() => {
    const counts: Record<ScheduleStatus, number> = {
      available: 0,
      booked: 0,
      blocked: 0,
      cancelled: 0,
    };
    for (const item of schedules.value) {
      if (item.status in counts) {
        counts[item.status]++;
      }
    }
    return counts;
  });

  async function fetchSchedules(extraFilters: ScheduleFilters = {}) {
    loading.value = true;
    error.value = null;
    try {
      const res = await scheduleService.getAll({
        ...filters.value,
        year: currentYear.value,
        month: currentMonth.value + 1,
        ...extraFilters,
      });
      schedules.value = res.data ?? [];
      if (res.meta) {
        pagination.value = res.meta;
      }
    } catch (e: any) {
      error.value = e?.response?.data?.message ?? 'Failed to load schedules.';
      schedules.value = [];
    } finally {
      loading.value = false;
    }
  }

  async function createSchedule(payload: SchedulePayload): Promise<Schedule> {
    saving.value = true;
    error.value = null;
    try {
      const res = await scheduleService.create(payload);
      await fetchSchedules();
      return res.data;
    } finally {
      saving.value = false;
    }
  }

  async function updateSchedule(
    id: number,
    payload: Partial<SchedulePayload>
  ): Promise<Schedule> {
    saving.value = true;
    error.value = null;
    try {
      const res = await scheduleService.update(id, payload);
      await fetchSchedules();
      return res.data;
    } finally {
      saving.value = false;
    }
  }

  async function deleteSchedule(id: number): Promise<void> {
    saving.value = true;
    error.value = null;
    try {
      await scheduleService.delete(id);
      schedules.value = schedules.value.filter((s) => s.id !== id);
    } finally {
      saving.value = false;
    }
  }

  function prevMonth() {
    if (currentMonth.value === 0) {
      currentMonth.value = 11;
      currentYear.value--;
    } else {
      currentMonth.value--;
    }
  }

  function nextMonth() {
    if (currentMonth.value === 11) {
      currentMonth.value = 0;
      currentYear.value++;
    } else {
      currentMonth.value++;
    }
  }

  function goToToday() {
    const now = new Date();
    currentYear.value = now.getFullYear();
    currentMonth.value = now.getMonth();
    selectedDate.value = formatDateKey(now);
  }

  function setSelectedDate(dateKey: string) {
    selectedDate.value = dateKey;
  }

  function resetFilters() {
    filters.value = {
      search: '',
      status: '',
      doctor_id: '',
      branch_id: '',
      per_page: 200,
    };
  }

  return {
    schedules,
    loading,
    saving,
    error,
    currentYear,
    currentMonth,
    selectedDate,
    filters,
    pagination,
    schedulesByDate,
    selectedDateSchedules,
    statusCounts,
    fetchSchedules,
    createSchedule,
    updateSchedule,
    deleteSchedule,
    prevMonth,
    nextMonth,
    goToToday,
    setSelectedDate,
    resetFilters,
  };
});
