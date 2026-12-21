import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { appointmentService } from '@/services/PatientInfo/appointmentService';
import type {
  Appointment,
  AppointmentFilters,
  AppointmentPayload,
  AppointmentStatus,
} from '@/types/PatientModule/appointment';

function formatDateKey(date: Date): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export const useAppointmentStore = defineStore('appointment', () => {
  const today = new Date();

  const appointments = ref<Appointment[]>([]);
  const loading = ref(false);
  const saving = ref(false);
  const error = ref<string | null>(null);

  const currentYear = ref(today.getFullYear());
  const currentMonth = ref(today.getMonth()); // 0-indexed (0 = Jan)
  const selectedDate = ref<string>(formatDateKey(today));

  const filters = ref<AppointmentFilters>({
    search: '',
    status: '',
    branch_id: '',
    doctor_id: '',
    per_page: 200,
  });

  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 200,
    total: 0,
  });

  const appointmentsByDate = computed<Record<string, Appointment[]>>(() => {
    const map: Record<string, Appointment[]> = {};
    for (const appt of appointments.value) {
      const key = appt.appointment_date?.slice(0, 10);
      if (!key) continue;
      if (!map[key]) map[key] = [];
      map[key].push(appt);
    }
    return map;
  });

  const selectedDateAppointments = computed<Appointment[]>(() => {
    return appointmentsByDate.value[selectedDate.value] ?? [];
  });

  const statusCounts = computed<Record<AppointmentStatus, number>>(() => {
    const counts: Record<AppointmentStatus, number> = {
      scheduled: 0,
      confirmed: 0,
      completed: 0,
      cancelled: 0,
      no_show: 0,
    };
    for (const appt of appointments.value) {
      if (appt.status in counts) {
        counts[appt.status]++;
      }
    }
    return counts;
  });

  async function fetchAppointments(extraFilters: AppointmentFilters = {}) {
    loading.value = true;
    error.value = null;
    try {
      const res = await appointmentService.getAll({
        ...filters.value,
        year: currentYear.value,
        month: currentMonth.value + 1,
        ...extraFilters,
      });
      appointments.value = res.data ?? [];
      
      
      if (res.meta) {
        pagination.value = res.meta;
      }
    } catch (e: any) {
      error.value = e?.response?.data?.message ?? 'Failed to load appointments.';
      appointments.value = [];
    } finally {
      loading.value = false;
    }
  }

  async function createAppointment(payload: AppointmentPayload): Promise<Appointment> {
    saving.value = true;
    error.value = null;
    try {
      

      const res = await appointmentService.create(payload);
      await fetchAppointments();
      return res.data;
    } finally {
      saving.value = false;
    }
  }

  async function updateAppointment(
    id: number,
    payload: Partial<AppointmentPayload>
  ): Promise<Appointment> {
    saving.value = true;
    error.value = null;
    try {
      const res = await appointmentService.update(id, payload);
      await fetchAppointments();
      return res.data;
    } finally {
      saving.value = false;
    }
  }

  async function deleteAppointment(id: number): Promise<void> {
    saving.value = true;
    error.value = null;
    try {
      await appointmentService.delete(id);
      appointments.value = appointments.value.filter((a) => a.id !== id);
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
      branch_id: '',
      doctor_id: '',
      per_page: 200,
    };
  }

  return {
    appointments,
    loading,
    saving,
    error,
    currentYear,
    currentMonth,
    selectedDate,
    filters,
    pagination,
    appointmentsByDate,
    selectedDateAppointments,
    statusCounts,
    fetchAppointments,
    createAppointment,
    updateAppointment,
    deleteAppointment,
    prevMonth,
    nextMonth,
    goToToday,
    setSelectedDate,
    resetFilters,
  };
});
