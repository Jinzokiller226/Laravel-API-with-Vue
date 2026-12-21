<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { isAxiosError } from 'axios';
import Swal from 'sweetalert2';
import { useAppointmentStore } from '@/stores/appointmentStore';
import { useUserStore } from '@/stores/userStore';
import { patientInfoService } from '@/services/PatientInfo/patientinfoService';
import { doctorsService } from '@/services/doctorService';
import { branchesService } from '@/services/branchService';
import type {
  Appointment,
  AppointmentPayload,
  AppointmentStatus,
} from '@/types/PatientModule/appointment';
import type { PatientInfo } from '@/types/PatientModule/patientinfo';
import type { Doctors } from '@/types/doctors';
import type { Branches } from '@/types/branches';

const appointmentStore = useAppointmentStore();
const userStore = useUserStore();
const {
  appointments,
  loading,
  saving,
  error,
  currentYear,
  currentMonth,
  selectedDate,
  filters,
  appointmentsByDate,
  selectedDateAppointments,
  statusCounts,
} = storeToRefs(appointmentStore);

const viewMode = ref<'calendar' | 'table'>('calendar');
const showModal = ref(false);
const editingId = ref<number | null>(null);
const formErrors = ref<Record<string, string[]>>({});

const patients = ref<PatientInfo[]>([]);
const doctors = ref<Doctors[]>([]);
const branches = ref<Branches[]>([]);
const userBranchId = computed(() => userStore.loggedUser?.branch_id ?? null);

const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const monthNames = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
];

const statusOptions: { value: AppointmentStatus; label: string }[] = [
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'confirmed', label: 'Confirmed' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' },
  { value: 'no_show', label: 'No Show' },
];

const appointmentTypes = [
  'Consultation',
  'Follow-up',
  'Check-up',
  'Procedure',
  'Emergency',
  'Vaccination',
];

const defaultForm = (date = selectedDate.value): AppointmentPayload => ({
  branch_id: null,
  patient_id: null,
  doctor_id: null,
  appointment_number: '',
  appointment_date: date,
  start_time: '09:00',
  end_time: '09:30',
  appointment_type: 'Consultation',
  status: 'scheduled',
  notes: '',
  created_by: userStore.selectedUser?.id ?? null,
});

const form = ref<AppointmentPayload>(defaultForm());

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
  appointments: Appointment[];
}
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
      appointments: appointmentsByDate.value[key] ?? [],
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
      appointments: appointmentsByDate.value[key] ?? [],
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
        appointments: appointmentsByDate.value[key] ?? [],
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

function statusBadgeClass(status: AppointmentStatus): string {
  switch (status) {
    case 'confirmed':
      return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';
    case 'completed':
      return 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30';
    case 'cancelled':
      return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30';
    case 'no_show':
      return 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30';
    default:
      return 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border-indigo-500/30';
  }
}

function statusDotClass(status: AppointmentStatus): string {
  switch (status) {
    case 'confirmed':
      return 'bg-emerald-500';
    case 'completed':
      return 'bg-sky-500';
    case 'cancelled':
      return 'bg-rose-500';
    case 'no_show':
      return 'bg-amber-500';
    default:
      return 'bg-indigo-500';
  }
}

function statusLabel(status: AppointmentStatus): string {
  return statusOptions.find((s) => s.value === status)?.label ?? status;
}

function openCreateModal(dateKey = selectedDate.value) {
  editingId.value = null;
  formErrors.value = {};
  form.value = defaultForm(dateKey);
  showModal.value = true;
}

function openEditModal(appt: Appointment) {
  editingId.value = appt.id;
  formErrors.value = {};
  form.value = {
    branch_id: appt.branch_id,
    patient_id: appt.patient_id,
    doctor_id: appt.doctor_id,
    appointment_number: appt.appointment_number,
    appointment_date: appt.appointment_date?.slice(0, 10) ?? selectedDate.value,
    start_time: appt.start_time?.slice(0, 5) ?? '09:00',
    end_time: appt.end_time?.slice(0, 5) ?? '09:30',
    appointment_type: appt.appointment_type,
    status: appt.status,
    notes: appt.notes ?? '',
    created_by: appt.created_by,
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
      await appointmentStore.updateAppointment(editingId.value, form.value);
      Swal.fire({
        title: 'Updated',
        text: 'Appointment updated successfully.',
        icon: 'success',
        timer: 1800,
        showConfirmButton: false,
      });
    } else {
      console.log(form.value);
      form.value['appointment_number'] = Math.random().toString(36).substring(2, 10) + '-' + form.value['patient_id'];
   
      await appointmentStore.createAppointment(form.value);
      Swal.fire({
        title: form.value['appointment_type'],
        text: 'Appointment created successfully.',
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
          ? (e.response?.data?.message ?? 'Could not save appointment. Verify the /api/appointments endpoint is available.')
          : 'Unexpected error while saving appointment.',
        icon: 'error',
      });
    }
  }
}

async function confirmDelete(appt: Appointment) {
  const result = await Swal.fire({
    title: 'Delete appointment?',
    text: `Remove ${appt.appointment_number || 'this appointment'} for ${appt.patient_name || 'patient'}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e11d48',
    confirmButtonText: 'Delete',
  });
  if (!result.isConfirmed) return;

  try {
    await appointmentStore.deleteAppointment(appt.id);
    Swal.fire({
      title: 'Deleted',
      text: 'Appointment removed.',
      icon: 'success',
      timer: 1500,
      showConfirmButton: false,
    });
  } catch (e) {
    Swal.fire({
      title: 'Delete Failed',
      text: isAxiosError(e)
        ? (e.response?.data?.message ?? 'Could not delete appointment.')
        : 'Unexpected error.',
      icon: 'error',
    });
  }
}

async function loadDropdowns() {
  const [pRes, dRes, bRes] = await Promise.allSettled([
    patientInfoService.getAll(1, ''),
    doctorsService.getAll(1, ''),
    branchesService.getAll(1, ''),
  ]);
  if (pRes.status === 'fulfilled') patients.value = pRes.value.data ?? [];
  if (dRes.status === 'fulfilled') doctors.value = dRes.value.data ?? [];
  if (bRes.status === 'fulfilled') branches.value = bRes.value.data ?? [];
}

function handlePrevMonth() {
  appointmentStore.prevMonth();
  appointmentStore.fetchAppointments();
}

function handleNextMonth() {
  appointmentStore.nextMonth();
  appointmentStore.fetchAppointments();
}

function handleToday() {
  appointmentStore.goToToday();
  appointmentStore.fetchAppointments();
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => [filters.value.search, filters.value.status, filters.value.branch_id, filters.value.doctor_id],
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      appointmentStore.fetchAppointments();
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
  appointmentStore.fetchAppointments();
  loadDropdowns();
});
</script>

<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100">
          Appointments
        </h1>
        <!-- <p class="text-sm text-slate-600 dark:text-slate-400">
          Calendar schedule &amp; management powered by <code class="text-xs px-1.5 py-0.5 rounded bg-white/50 dark:bg-slate-800/60 border border-white/60 dark:border-white/10">/api/appointments</code>
        </p> -->
      </div>

      <button
        type="button"
        @click="openCreateModal(selectedDate)"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600/90 hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/20 backdrop-blur-md transition cursor-pointer"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        New Appointment
      </button>
    </div>
    
    <!-- Status Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total (Month)</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ appointments.length }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-indigo-600 dark:text-indigo-300">Scheduled</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.scheduled }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-emerald-600 dark:text-emerald-300">Confirmed</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.confirmed }}</p>
      </div>
      <div class="rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl p-3.5 shadow-sm">
        <p class="text-xs font-medium text-sky-600 dark:text-sky-300">Completed</p>
        <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ statusCounts.completed }}</p>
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
            placeholder="Search patient, doctor, #..."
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
        @click="appointmentStore.fetchAppointments()"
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
                  @click="appointmentStore.setSelectedDate(cell.dateKey)"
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
                      :title="`Add appointment on ${cell.dateKey}`"
                    >
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                      </svg>
                    </button>
                  </div>

                  <div class="space-y-1">
                    <button
                      v-for="appt in cell.appointments.slice(0, 3)"
                      :key="appt.id"
                      type="button"
                      @click.stop="openEditModal(appt)"
                      :class="[
                        'w-full flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-left text-[11px] font-medium truncate transition hover:brightness-95 cursor-pointer',
                        statusBadgeClass(appt.status),
                      ]"
                    >
                      <span :class="['h-1.5 w-1.5 shrink-0 rounded-full', statusDotClass(appt.status)]"></span>
                      <span class="shrink-0 opacity-80">{{ appt.start_time }}</span>
                      <span class="truncate">{{ appt.patient_name || appt.appointment_number }}</span>
                    </button>
                    <p
                      v-if="cell.appointments.length > 3"
                      class="px-1 text-[10px] font-semibold text-indigo-600 dark:text-indigo-300"
                    >
                      +{{ cell.appointments.length - 3 }} more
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
          Loading appointments...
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
            v-if="!selectedDateAppointments.length"
            class="py-10 text-center text-sm text-slate-500 dark:text-slate-400"
          >
            No appointments scheduled for this date.
          </div>

          <div
            v-for="appt in selectedDateAppointments"
            :key="appt.id"
            class="rounded-xl border border-white/60 dark:border-white/10 bg-white/50 dark:bg-slate-800/55 p-3 space-y-2 transition hover:bg-white/75 dark:hover:bg-slate-800/75"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                  {{ appt.start_time }} – {{ appt.end_time }}
                </p>
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">
                  {{ appt.patient_name || 'Unassigned Patient' }}
                </p>
              </div>
              <span
                :class="[
                  'shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                  statusBadgeClass(appt.status),
                ]"
              >
                {{ statusLabel(appt.status) }}
              </span>
            </div>

            <div class="text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
              <p v-if="appt.doctor_name"><span class="opacity-70">Doctor:</span> {{ appt.doctor_name }}</p>
              <p v-if="appt.branch_name"><span class="opacity-70">Branch:</span> {{ appt.branch_name }}</p>
              <p><span class="opacity-70">Type:</span> {{ appt.appointment_type }}</p>
              <p v-if="appt.notes" class="italic opacity-80 line-clamp-2">{{ appt.notes }}</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1 border-t border-white/40 dark:border-white/10">
              <button
                type="button"
                @click="openEditModal(appt)"
                class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline cursor-pointer"
              >
                Edit
              </button>
              <button
                type="button"
                @click="confirmDelete(appt)"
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
              <th class="px-4 py-3">Appt #</th>
              <th class="px-4 py-3">Date &amp; Time</th>
              <th class="px-4 py-3">Patient</th>
              <th class="px-4 py-3">Doctor</th>
              <th class="px-4 py-3">Branch</th>
              <th class="px-4 py-3">Type</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="8" class="px-4 py-10 text-center text-sm text-body-subtle">
                Loading appointments...
              </td>
            </tr>
            <tr v-else-if="!appointments.length">
              <td colspan="8" class="px-4 py-10 text-center text-sm text-body-subtle">
                No appointments found for {{ monthLabel }}.
              </td>
            </tr>
            <tr
              v-for="appt in appointments"
              :key="appt.id"
              class="border-b last:border-b-0 border-default hover:bg-neutral-tertiary-soft transition"
            >
              <td class="px-4 py-3 font-medium text-heading whitespace-nowrap">
                {{ appt.appointment_number }}
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <div class="font-medium text-heading">{{ appt.appointment_date }}</div>
                <div class="text-xs text-body-subtle">{{ appt.start_time }} – {{ appt.end_time }}</div>
              </td>
              <td class="px-4 py-3">{{ appt.patient_name || '—' }}</td>
              <td class="px-4 py-3">{{ appt.doctor_name || '—' }}</td>
              <td class="px-4 py-3">{{ appt.branch_name || '—' }}</td>
              <td class="px-4 py-3">{{ appt.appointment_type }}</td>
              <td class="px-4 py-3">
                <span
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                    statusBadgeClass(appt.status),
                  ]"
                >
                  <span :class="['h-1.5 w-1.5 rounded-full', statusDotClass(appt.status)]"></span>
                  {{ statusLabel(appt.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                <button
                  type="button"
                  @click="openEditModal(appt)"
                  class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:underline cursor-pointer"
                >
                  Edit
                </button>
                <button
                  type="button"
                  @click="confirmDelete(appt)"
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
              {{ editingId !== null ? 'Edit Appointment' : 'New Appointment' }}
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
                  v-model="form.appointment_date"
                  type="date"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                />
                <p v-if="formErrors.appointment_date" class="mt-1 text-xs text-rose-500">{{ formErrors.appointment_date[0] }}</p>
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
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Patient</label>
                <select
                  v-model="form.patient_id"
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                >
                  <option :value="null">Select patient</option>
                  <option v-for="p in patients" :key="p.id" :value="p.id">
                    {{ p.patient_name }}
                  </option>
                </select>
                <p v-if="formErrors.patient_id" class="mt-1 text-xs text-rose-500">{{ formErrors.patient_id[0] }}</p>
              </div>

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
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Branch</label>
                <select
                  v-model="form.branch_id"
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                >
                  <option :value="null">Select branch</option>
                  <option v-for="b in branches" :key="b.id" :value="b.id">
                    {{ b.branch_name }}
                  </option>
                </select>
                <p v-if="formErrors.branch_id" class="mt-1 text-xs text-rose-500">{{ formErrors.branch_id[0] }}</p>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Type</label>
                <select
                  v-model="form.appointment_type"
                  required
                  class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white/70 dark:bg-slate-800/70 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-400"
                >
                  <option v-for="t in appointmentTypes" :key="t" :value="t">
                    {{ t }}
                  </option>
                </select>
                <p v-if="formErrors.appointment_type" class="mt-1 text-xs text-rose-500">{{ formErrors.appointment_type[0] }}</p>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Notes</label>
              <textarea
                v-model="form.notes"
                rows="3"
                placeholder="Optional appointment notes..."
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
                {{ saving ? 'Saving...' : editingId !== null ? 'Update Appointment' : 'Create Appointment' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>