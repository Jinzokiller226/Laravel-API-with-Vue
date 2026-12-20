<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed } from '@vue/reactivity';
import { isAxiosError } from 'axios';
import {  ref,onMounted,watch } from 'vue';
import { patientInfoService,  } from '@/services/PatientInfo/patientinfoService';
import type { PatientInfo ,PatientInfoPayload} from '@/types/PatientModule/patientinfo';
import {useUserStore} from '@/stores/userStore';
import Swal from 'sweetalert2';


interface Patient {
     id: number;
    patient_name: string;
    patient_address: string;
    patient_email: string;
    patient_contact: string;
    branch_id: number;
    branch_desc: string;
    is_active: string;
    created_by: number;
}

interface Branches{
    id: number
    branch_name: string
}
const unwrap = <T,>(payload: any): T[] => {
  const list = Array.isArray(payload) ? payload : payload?.data
  return Array.isArray(list) ? list.filter(Boolean) : []
}
const doctors = ref<Patient[]>([]);
const branches = ref<Branches[]>([])
const searchQuery = ref('');
const searching = ref(false);
const loading = ref<boolean>(true);
const error = ref<string | null>(null);
const showModal = ref(false);
const modalfunction = ref<string | null>(null);
const editingID = ref<number | null>(null);
const userStore = useUserStore();

const form = ref<PatientInfoPayload>({
    patient_name: '',
    patient_address: '',
    patient_email: '',
    patient_contact: '',
    branch_id: 0,
    is_active: 'active',
    created_by: userStore.selectedUser?.id || 0,
});
const getInitials = (name: string): string => {
    return name
        .trim()
        .split(/\s+/)
        .map(word => word[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
}



</script>

<template>
   
      <div class="pt-8 min-h-screen  rounded-base">
         <h2 class="text-4xl p-4 font-bold">Patient List</h2>
      <div class="content-center justify-center px-6 py-2 ">
            <div class="w-xs xs:w-1/2 flex justify-left content-left  border  border-slate-400 dark:border-white/15 shadow-md rounded-xl h-18 p-6 mx-4 bg-slate-200 dark:bg-slate-900/50 dark:backdrop-blur-xl ">
                <h1 class="flex mx-2 font-bold">Add Patient </h1>
                <button type="button" class="inline-flex self-center items-center justify-center  text-white bg-brand hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-xs rounded-base w-8 h-8 focus:outline-none">
                    <svg class="w-6 h-6 text-white-400 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7 7V5"/>
                    </svg>
                </button>
            </div>
            
        </div>

      <div class="flex content-center justify-center p-10">
                <!-- Data Table  -->
                     <div class="relative w-full overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
                        <div class="flex items-center justify-between flex-column flex-wrap md:flex-row space-y-4 md:space-y-0 p-4">
                          
                            <label for="input-group-1" class="sr-only">Search</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                                    <svg class="w-4 h-4 text-body" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/></svg>
                                </div>
                                <input type="text" id="input-group-1" class="block w-full max-w-96 ps-9 pe-3 py-2 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body" placeholder="Search">
                            </div>
                        </div>
                        <table class="w-full text-sm text-left rtl:text-right text-body">
                            <thead class="text-sm text-body bg-neutral-secondary-medium border-b border-t border-default-medium">
                                <tr>
                                    
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Patient Name
                                    </th>
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Patient Address
                                    </th>
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Branch
                                    </th>
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Status
                                    </th>
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-neutral-primary-soft border-b border-default hover:bg-neutral-secondary-medium">
                                   
                                    <th scope="row" class="flex items-center px-6 py-4 text-heading whitespace-nowrap">
                                        
                                        <div class="ps-3">
                                            <div class="text-base font-semibold">Neil Sims</div>  <!-- Patient Name -->
                                            <div class="font-normal text-body">neil.sims@flowbite.com</div> <!-- Patient Contact -->
                                        </div>  
                                    </th>
                                    <td class="px-6 py-4">
                                        React Developer <!-- Patient Address -->
                                    </td>
                                    <td class="px-6 py-4">
                                        React Developer <!-- Branch -->
                                    </td>
                                    <td class="px-6 py-4"> <!-- Patient Active -->
                                        <div class="flex items-center">
                                            <div class="h-2.5 w-2.5 rounded-full bg-success me-2"></div> Online
                                        </div>
                                    </td>
                                    <td class="px-6 py-4"> 
                                        <a href="#" class="font-medium text-fg-brand hover:underline">View Profile</a> |
                                        <a href="#" class="font-medium text-fg-brand hover:underline">Edit user</a>
                                    </td>
                                </tr>
                                
                            </tbody>
                        </table>
                    </div>
            

          </div>
      </div>
  
</template>