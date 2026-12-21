<script setup lang="ts">


import axiosInstance from '@/lib/axios';
import { AxiosError } from 'axios';
import { onMounted, ref, provide,computed } from 'vue';
import { initFlowbite } from 'flowbite';
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useUserStore } from '@/stores/userStore';
import { storeToRefs } from 'pinia'
import Swal from 'sweetalert2';
import { ComputedRefSymbol } from '@vue/reactivity';


const route = useRoute()
const userStore = useUserStore()
const { loggedUser, roles, permissions } = storeToRefs(userStore)
// const appMenuOpen = ref(
//   ['/dashboard/roles', '/dashboard/users', '/dashboard/doctors', '/dashboard/category', '/dashboard/branch']
//     .includes(route.path)
// )

const patientOpen = ref(false)
onMounted( async ()=> {
  initFlowbite()
  
})

const user = ref({
    id: 0,
    name: "",
    email: "",
    role_id: "",
    branch_id: ""

});


const router = useRouter()
provide('currentUser', user);
const sidebarRoleID = computed(() => loggedUser.value?.role_id)
const sidebarRoleName = computed(() => roles.value[0])


const getUser = async() => {


    try{
        const response = await axiosInstance.get('/user');
       
        user.value = response.data;
       
       userStore.setUser( response.data)
      
      

      //  console.log(loggedUser.value);
        
    
    }catch (e){
         if( e instanceof AxiosError && e.response?.status === 401 ){
          router.push('/error401');
        }

    }
};


const logout = async() => {
    try{
        const response = await axiosInstance.post('/logout');
        user.value = {
           id: 0,
            name: "",
            email: "",
              role_id: "",
            branch_id: ""
          
        };
         userStore.clearUser;
        router.push('/login');
    
    }catch (e){
        if( e instanceof AxiosError && e.response?.status === 401 ){
          router.push('/error401');
        }

    }
};
// ------------------ Change Password ------------------
  const passwordForm = ref({
  current_password: '',
  password: '',
  password_confirmation: ''
});
const passwordErrors = ref<Record<string, string[]>>({});
const passwordMessage = ref('');
const passwordLoading = ref(false);

function resetPasswordForm() {
  passwordForm.value = { current_password: '', password: '', password_confirmation: '' };
  passwordErrors.value = {};
  passwordMessage.value = '';
}

const changePassword = async () => {
  passwordLoading.value = true;
  passwordErrors.value = {};
  passwordMessage.value = '';
  try {
    await axiosInstance.put('/user/password', passwordForm.value);
    resetPasswordForm();
     Swal.fire({
      title: "Password Updated",
      text: "Your password has been updated successfully.",
      icon: "success",
    });
  } catch (e) {
    if (e instanceof AxiosError && e.response?.status === 422) {
      passwordErrors.value = e.response.data.errors ?? {};
    } else if (e instanceof AxiosError && e.response?.status === 401) {
      router.push('/error401');
    }
  } finally {
    passwordLoading.value = false;
  }
};

// ------------------ Change Password ------------------
// ------------------ Edit Profile ------------------
  const profileForm = ref({
  name: '',
  email: ''
});
const profileErrors = ref<Record<string, string[]>>({});
const profileMessage = ref('');
const profileLoading = ref(false);

const updateProfile = async () => {
  profileLoading.value = true;
  profileErrors.value = {};
  profileMessage.value = '';
  try {
    await axiosInstance.put(`/users/${user.value.id}`, user.value);
    Swal.fire({
      title: "Profile Updated",
      text: "Your profile has been updated successfully.",
      icon: "success",
    });
  } catch (e) {
    if (e instanceof AxiosError && e.response?.status === 422) {
      profileErrors.value = e.response.data.errors ?? {};
    } else if (e instanceof AxiosError && e.response?.status === 401) {
      router.push('/error401');
    }
  } finally {
    profileLoading.value = false;
  }
};





// ------------------ Edit Profile ------------------
//------------------ Dark Mode ------------------
const isDarkMode = ref(localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches));

const toggleDarkMode = () => {
isDarkMode.value = !isDarkMode.value;
localStorage.setItem('theme', isDarkMode.value ? 'dark' : 'light');
document.documentElement.classList.toggle('dark', isDarkMode.value);
};

onMounted(() => {
getUser();
document.documentElement.classList.toggle('dark', isDarkMode.value);
});


</script>
<template>
  <!-- Glass needs something colorful behind it: soft gradient + blurred blobs -->
      <div class="relative isolate min-h-screen bg-gradient-to-br from-sky-100 via-indigo-100 to-fuchsia-100 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
      <div class="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-indigo-400/40 dark:bg-indigo-500/25 blur-3xl"></div>
      <div class="absolute top-1/3 -right-24 h-[28rem] w-[28rem] rounded-full bg-fuchsia-300/40 dark:bg-fuchsia-500/20 blur-3xl"></div>
      <div class="absolute -bottom-32 left-1/3 h-96 w-96 rounded-full bg-sky-400/40 dark:bg-sky-500/20 blur-3xl"></div>
    </div>

    <!-- TOP NAV -->
    <nav class="fixed top-3 left-3 right-3 sm:left-[17rem] z-40 rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 backdrop-blur-xl shadow-[0_8px_32px_rgba(31,38,135,0.12)] text-slate-700 dark:text-slate-200">
      <div class="px-3 py-2.5 lg:px-5">
        <div class="flex items-center justify-between">
          <div class="flex items-center justify-start rtl:justify-end">
            <button data-drawer-target="top-bar-sidebar" data-drawer-toggle="top-bar-sidebar" aria-controls="top-bar-sidebar" type="button"
              class="sm:hidden text-slate-700 dark:text-slate-200 bg-transparent border border-transparent hover:bg-white/50 dark:hover:bg-white/10 focus:ring-4 focus:ring-white/60 dark:focus:ring-white/20 font-medium leading-5 rounded-xl text-sm p-2 focus:outline-none">
              <span class="sr-only">Open sidebar</span>
              <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M5 7h14M5 12h14M5 17h10"/>
              </svg>
            </button>
            <!-- logo only needed on mobile; the sidebar shows it on desktop -->
            <a href="/dashboard" class="flex items-center ms-2 sm:hidden">
              <img src="../../assets/InsysLogo.png" class="h-6 me-2" alt="InsysLogo" />
              <span class="text-lg font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">Insys App</span>
            </a>
          </div>

          <div class="flex items-center">
          <button @click="toggleDarkMode" type="button" class="p-2 mr-3 text-slate-700 dark:text-slate-200 bg-white/50 dark:bg-slate-800/50 hover:bg-white/80 dark:hover:bg-white/15 dark:hover:bg-slate-700/80 rounded-xl border border-white/60 dark:border-slate-700/60 shadow-sm transition flex items-center justify-center" :title="isDarkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
          <svg v-if="!isDarkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
          </svg>
          <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
          </svg>
          </button>
            <div class="flex items-center ms-3">
              <div>
                <button type="button" class="flex text-sm rounded-full ring-2 ring-white/70 hover:ring-indigo-300 focus:ring-4 focus:ring-indigo-200 transition" aria-expanded="false" data-dropdown-toggle="dropdown-user">
                  <span class="sr-only">Open user menu</span>
                  <img class="w-9 h-9 rounded-full" src="https://flowbite.com/docs/images/people/profile-picture-5.jpg" alt="user photo">
                </button>
              </div>
              <!-- nested blur doesn't render inside a blurred parent, so this panel is more opaque -->
              <div class="z-50 hidden w-48 rounded-2xl border border-white/70 dark:border-white/15 bg-white/90 dark:bg-slate-900/95 shadow-xl" id="dropdown-user">
                <div class="px-4 py-3 border-b border-slate-200/70 dark:border-white/10" role="none">
                  <p class="text-sm font-semibold text-slate-800 dark:text-slate-100" role="none">
                    {{user.name}}
                  </p>
                  <p class="text-sm text-slate-500 dark:text-slate-400 truncate" role="none">
                    {{user.email}}
                  </p>
                  <p class="text-sm text-slate-500 dark:text-slate-400 truncate" role="none">
                    {{sidebarRoleName}}
                  </p>
                </div>
                <ul class="p-2 text-sm text-slate-700 dark:text-slate-200 font-medium" role="none">
                  <li>
                   <button type="button"
                      data-drawer-target="drawer-profile"
                      data-drawer-show="drawer-profile"
                      data-drawer-placement="right"
                      aria-controls="drawer-profile"
                      class="inline-flex items-center w-full px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300 transition"
                      role="menuitem">
                      Edit Profile
                    </button>
                  </li>
                  <li>
                    <a href="#" @click="logout" class="inline-flex items-center w-full px-3 py-2 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-500/20 hover:text-rose-700 dark:hover:text-rose-300 transition" role="menuitem">Sign out</a>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <!-- SIDEBAR -->
    <aside id="top-bar-sidebar" class="fixed top-0 left-0 z-50 w-64 h-full p-3 transition-transform -translate-x-full sm:translate-x-0" aria-label="Sidebar">
      <div class="h-full flex flex-col rounded-2xl border border-white/60 dark:border-white/10 bg-white/30 dark:bg-slate-900/45 backdrop-blur-2xl shadow-[0_8px_32px_rgba(31,38,135,0.15)]">

        <!-- brand -->
        <div class="w-full px-4 py-4 flex justify-center rounded-t-2xl border-b border-white/50 dark:border-white/10 bg-white/30 dark:bg-slate-900/45">
          <a href="/dashboard" class="flex items-center">
            <img src="../../assets/InsysLogo.png" class="h-6 me-2" alt="InsysLogo" />
            <span class="flex items-center text-lg text-slate-800 dark:text-slate-100 font-semibold whitespace-nowrap">Insys App</span>
          </a>
        </div>

        <ul class="space-y-1 p-3 font-medium">
          <li>
            <RouterLink
              class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
              exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
              to="/dashboard">
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6.025A7.5 7.5 0 1 0 17.975 14H10V6.025Z"/><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 3c-.169 0-.334.014-.5.025V11h7.975c.011-.166.025-.331.025-.5A7.5 7.5 0 0 0 13.5 3Z"/></svg>
              <span class="ms-3">Dashboard</span>
            </RouterLink>
          </li>

          <li>
            <RouterLink
              class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
              exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
              to="/dashboard/scheduleboard">
              <!-- calendar icon (was a duplicate of the dashboard icon) -->
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16m-8-3V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Zm3-7h.01v.01H8V13Zm4 0h.01v.01H12V13Zm4 0h.01v.01H16V13Zm-8 4h.01v.01H8V17Zm4 0h.01v.01H12V17Zm4 0h.01v.01H16V17Z"/></svg>
              <span class="ms-3">Scheduling</span>
            </RouterLink>
          </li>
          <li>
            <RouterLink
              class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
              exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
              to="/dashboard">
              <!-- calendar icon (was a duplicate of the dashboard icon) -->
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16m-8-3V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Zm3-7h.01v.01H8V13Zm4 0h.01v.01H12V13Zm4 0h.01v.01H16V13Zm-8 4h.01v.01H8V17Zm4 0h.01v.01H12V17Zm4 0h.01v.01H16V17Z"/></svg>
              <span class="ms-3">POS</span>
            </RouterLink>
          </li>

          <li>
            <RouterLink
              class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
              exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
              to="/dashboard">
              <!-- calendar icon (was a duplicate of the dashboard icon) -->
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16m-8-3V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Zm3-7h.01v.01H8V13Zm4 0h.01v.01H12V13Zm4 0h.01v.01H16V13Zm-8 4h.01v.01H8V17Zm4 0h.01v.01H12V17Zm4 0h.01v.01H16V17Z"/></svg>
              <span class="ms-3">Inventory</span>
            </RouterLink>
          </li>


          <!-- <li>
            <RouterLink
              class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
              exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
              to="/dashboard/patientlist">
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M16 19h4a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2m-2.236-4a3 3 0 1 0 0-4M3 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
              </svg>
              <span class="ms-3">Patient Record</span>
            </RouterLink>
          </li> -->
          <li>
                <button
                  type="button"
                  @click="patientOpen = !patientOpen"
                  :aria-expanded="patientOpen"
                  class="flex items-center w-full justify-between px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-indigo-700 dark:hover:text-indigo-300 group"
                >
                  <svg class="w-6 h-5 text-gray-800 dark:text-slate-100 dark:text-white hover:bg-neutral-tertiary hover:text-indigo-700 dark:hover:text-indigo-300" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 6H5m2 3H5m2 3H5m2 3H5m2 3H5m11-1a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2M7 3h11a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Zm8 7a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z"/>
                   </svg>

                  <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Patients</span>
                  <svg class="w-5 h-5 transition-transform" :class="{ 'rotate-180': patientOpen }" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                </button>

                <ul v-show="patientOpen" class="py-3 px-3 space-y-2">
                  <li>
                    <RouterLink
                        class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
                        exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
                        to="/dashboard/patientlist">
                        <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                          <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M16 19h4a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2m-2.236-4a3 3 0 1 0 0-4M3 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        <span class="ms-3">Patient Record</span>
                      </RouterLink>
                  </li>
                  <li>
                    <RouterLink
                        class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm"
                        exact-active-class="!bg-white/80 dark:bg-slate-800/80 dark:!bg-white/15 !text-indigo-700 dark:!text-indigo-300 shadow-sm ring-1 ring-white dark:ring-white/20"
                        to="/dashboard/appointment">
                        <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                          <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M16 19h4a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2m-2.236-4a3 3 0 1 0 0-4M3 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        <span class="ms-3">Appointment</span>
                      </RouterLink>
                  </li>
                
                  
                </ul>
              </li>
          <li>
            <a href="#" class="group flex items-center px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm">
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 13h3.439a.991.991 0 0 1 .908.6 3.978 3.978 0 0 0 7.306 0 .99.99 0 0 1 .908-.6H20M4 13v6a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-6M4 13l2-9h12l2 9M9 7h6m-7 3h8"/></svg>
              <span class="flex-1 ms-3 whitespace-nowrap">Inbox</span>
              <!-- <span class="inline-flex items-center justify-center w-4.5 h-4.5 ms-2 text-xs font-medium text-fg-danger-strong bg-danger-soft border border-danger-subtle rounded-full">2</span> -->
            </a>
          </li>

          <li>
            <div class="my-2 mx-2 border-t border-white/60 dark:border-white/10"></div>
            <button id="dropdownRightButton" data-dropdown-toggle="dropdownRight" data-dropdown-placement="right"
              class="group flex items-center w-full px-3 py-2 rounded-xl text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-white/60 dark:hover:bg-white/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-sm" type="button">
              <svg class="shrink-0 w-5 h-5 transition duration-200 group-hover:scale-110" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
              </svg>
              <span class="flex-1 ms-3 text-left whitespace-nowrap">App Management</span>
              <svg class="w-4 h-4 opacity-60" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/></svg>
            </button>

            <div id="dropdownRight" class="z-[60] hidden w-56 rounded-2xl border border-white/70 dark:border-white/15 bg-white/90 dark:bg-slate-900/95 shadow-xl">
              <ul class="p-2 text-sm text-slate-700 dark:text-slate-200 font-medium" aria-labelledby="dropdownRightButton">
                <li>
                  <RouterLink to="/dashboard/roles" class="group flex items-center px-3 py-2 rounded-xl transition hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300">
                    <svg class="shrink-0 w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <span class="flex-1 ms-3 whitespace-nowrap">Role Management</span>
                  </RouterLink>
                </li>
                <li>
                  <RouterLink to="/dashboard/users" class="group flex items-center px-3 py-2 rounded-xl transition hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300">
                    <svg class="shrink-0 w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <span class="flex-1 ms-3 whitespace-nowrap">Users</span>
                  </RouterLink>
                </li>
                <li>
                  <RouterLink to="/dashboard/doctors" class="group flex items-center px-3 py-2 rounded-xl transition hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300">
                    <svg class="shrink-0 w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <span class="flex-1 ms-3 whitespace-nowrap">Doctors</span>
                  </RouterLink>
                </li>
                <li>
                  <RouterLink to="/dashboard/category" class="group flex items-center px-3 py-2 rounded-xl transition hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300">
                    <svg class="shrink-0 w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <span class="flex-1 ms-3 whitespace-nowrap">Category</span>
                  </RouterLink>
                </li>
                <li v-if="loggedUser?.role_id === 1">
                  <RouterLink to="/dashboard/branch" class="group flex items-center px-3 py-2 rounded-xl transition hover:bg-indigo-50 dark:hover:bg-indigo-500/20 hover:text-indigo-700 dark:hover:text-indigo-300">
                    <svg class="shrink-0 w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h11.586a1 1 0 0 1 .707.293l2.414 2.414a1 1 0 0 1 .293.707V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z"/>
                      <path stroke="currentColor" stroke-linejoin="round" stroke-width="2" d="M8 4h8v4H8V4Zm7 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    </svg>
                    <span class="flex-1 ms-3 whitespace-nowrap">Branch</span>
                  </RouterLink>
                </li>
              </ul>
            </div>
          </li>
        </ul>
      </div>
    </aside>

   
     <Teleport to="body">
  <div id="drawer-profile"
    class="fixed top-0 right-0 z-[70] h-screen w-96 max-w-full p-5 overflow-y-auto transition-transform translate-x-full
           rounded-l-3xl border-l border-y border-white/60 dark:border-white/10 bg-black/5 backdrop-blur-2xl
           shadow-[-8px_0_32px_rgba(31,38,135,0.18)]"
    tabindex="-1" aria-labelledby="drawer-profile-label">

    <!-- header -->
    <div class="flex items-center justify-between pb-4 mb-5 border-b border-white/50 dark:border-white/10">
      <h5 id="drawer-profile-label" class="inline-flex items-center text-lg font-semibold text-slate-800 dark:text-slate-100">
        <svg class="w-5 h-5 me-2 text-blue-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
          <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0H5Z"/>
        </svg>
        Edit Profile
      </h5>
      <button type="button" data-drawer-hide="drawer-profile" aria-controls="drawer-profile"
        class="w-9 h-9 flex items-center justify-center rounded-xl text-slate-600 dark:text-slate-300 hover:bg-white/60 dark:hover:bg-white/10 hover:text-slate-900 transition">
        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
          <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 17.94 6M18 18 6.06 6"/>
        </svg>
        <span class="sr-only">Close menu</span>
      </button>
    </div>

    <!-- avatar card -->
    <div class="flex items-center gap-3 p-3 mb-5 rounded-2xl border border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/50 shadow-sm">
      <img class="w-12 h-12 rounded-full ring-2 ring-white/80"
        src="https://flowbite.com/docs/images/people/profile-picture-5.jpg" alt="user photo" />
      <div class="min-w-0">
        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ user.name }}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ user.email }}</p>
      </div>
    </div>

    <!-- form -->
    <div class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Name</label>
        <input type="text" v-model="user.name"
          class="w-full rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400
                 focus:bg-white/80 dark:focus:bg-slate-900/80 focus:ring-2 focus:ring-blue-300 focus:border-blue-300 outline-none transition" />
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Email</label>
        <input type="email" v-model="user.email"
          class="w-full rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 px-3 py-2 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400
                 focus:bg-white/80 dark:focus:bg-slate-900/80 focus:ring-2 focus:ring-blue-300 focus:border-blue-300 outline-none transition" />
      </div>
        <div class="flex justify-end gap-3 pt-1">
        
        <button 
        @click="updateProfile"
        type="button"
          class="px-4 py-2 text-sm font-medium text-white rounded-xl bg-indigo-600/90 hover:bg-indigo-600 shadow-md shadow-indigo-500/30 transition">
          Save Details
        </button>
      </div>
      <!-- Separator -->
      <div class="my-6 h-px bg-gradient-to-r from-indigo-500  to-slate-500"></div>


      <div class="flex items-center gap-3 mb-4">
      <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">Change Password</span>
      <div class="h-px flex-1 bg-gradient-to-r from-white/80 to-transparent"></div>
    </div>

    <form class="space-y-4" @submit.prevent="changePassword">
      <div>
        <label for="current_password" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Current password</label>
        <input id="current_password" type="password" autocomplete="current-password" v-model="passwordForm.current_password"
          class="w-full rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 px-3 py-2 text-sm text-slate-800 dark:text-slate-100
                 focus:bg-white/80 dark:focus:bg-slate-900/80 focus:ring-2 focus:ring-indigo-300 focus:border-indigo-300 outline-none transition" />
        <p v-if="passwordErrors.current_password" class="mt-1 text-xs text-rose-600">{{ passwordErrors.current_password[0] }}</p>
      </div>

      <div>
        <label for="new_password" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">New password</label>
        <input id="new_password" type="password" autocomplete="new-password" v-model="passwordForm.password"
          class="w-full rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 px-3 py-2 text-sm text-slate-800 dark:text-slate-100
                 focus:bg-white/80 dark:focus:bg-slate-900/80 focus:ring-2 focus:ring-indigo-300 focus:border-indigo-300 outline-none transition" />
        <p v-if="passwordErrors.password" class="mt-1 text-xs text-rose-600">{{ passwordErrors.password[0] }}</p>
      </div>

      <div>
        <label for="confirm_password" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">Confirm new password</label>
        <input id="confirm_password" type="password" autocomplete="new-password" v-model="passwordForm.password_confirmation"
          class="w-full rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 px-3 py-2 text-sm text-slate-800 dark:text-slate-100
                 focus:bg-white/80 dark:focus:bg-slate-900/80 focus:ring-2 focus:ring-indigo-300 focus:border-indigo-300 outline-none transition" />
      </div>

      <!-- <p v-if="passwordMessage" class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-sm text-emerald-700">
        {{ passwordMessage }}
      </p> -->

      <div class="flex justify-end gap-3 pt-1">
        <button type="button" @click="resetPasswordForm"
          class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 rounded-xl border border-white/70 dark:border-white/15 bg-white/50 dark:bg-slate-900/55 hover:bg-white/80 dark:hover:bg-white/15 transition">
          Clear
        </button>
        <button type="submit" :disabled="passwordLoading"
          class="px-4 py-2 text-sm font-medium text-white rounded-xl bg-indigo-600/90 hover:bg-indigo-600 shadow-md shadow-indigo-500/30 transition disabled:opacity-50 disabled:cursor-not-allowed">
          {{ passwordLoading ? 'Updating...' : 'Update Password' }}
        </button>
      </div>
    </form>
    </div>
  </div>
</Teleport>
    <!-- PAGE CONTENT -->
    <div class="relative z-10 px-4 pb-6 pt-24 sm:ml-64 sm:pl-6">
      <RouterView />
    </div>
  </div>
</template>
<style>
html [drawer-backdrop] {
  background: rgba(255, 255, 255, 0.15) !important;
  backdrop-filter: blur(3px);
}
</style>