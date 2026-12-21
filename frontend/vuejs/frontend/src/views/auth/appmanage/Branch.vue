<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed } from '@vue/reactivity';
import { isAxiosError } from 'axios';
import {  ref,onMounted,watch } from 'vue';
import { branchesService } from '@/services/branchService';
import type { Branches, BranchesPayload } from '@/types/branches';
import { useUserStore } from '@/stores/userStore';
import Swal from 'sweetalert2';

interface Branch {
  id: number
  branch_name: string
  branch_desc: string
  is_active: string
  created_by: number
}
//States
const branch = ref<Branch[]>([]);
const searchQuery = ref('');
const searching = ref(false);
const loading = ref<boolean>(true);
const error = ref<string | null>(null);
const showModal = ref(false);
const modalfunction = ref<string | null>(null);
const editingID = ref<number | null>(null);
const userStore = useUserStore();
//FORM Format
const form  = ref<BranchesPayload> ({
  
  branch_name: '',
  branch_desc: '',
  is_active: '',
  created_by: userStore.selectedUser?.id ?? 0,
 });

//

// Edit Form
 const editForm = ref<Branches> ({
  
  id:0,
  branch_name: '',
  branch_desc: '',
   is_active: '',
    created_by: userStore.selectedUser?.id ?? 0,
 });

//Form Validation
const isFormValid = computed(() => {
  return branch.value.some((Branch) => Branch.branch_name) && branch.value.some((Branch) => Branch.branch_desc) && branch.value.some((Branch) => Branch.is_active)
  && branch.value.some((Branch) => Branch.created_by);
});

const statusOptions = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
]


// Modal Function
function openAddBranchModal() {
 
  showModal.value = true;
  modalfunction.value = 'addBranch';
    form.value = {
      
        branch_name: '',
        branch_desc: '',
        is_active: '',
        created_by: userStore.selectedUser?.id ?? 0,
        };
}
//

function closeModal() {
  showModal.value = false;
  modalfunction.value = null;
}

function openEditBranchModal(branch: Branch) {
  showModal.value = true;
  modalfunction.value = 'editRole';
  console.log('Editing branch:', branch);
  // Populate the form with the selected role's data
  editingID.value = branch.id;
  editForm.value.id = editingID.value;
  editForm.value.branch_name = branch.branch_name;
  editForm.value.branch_desc = branch.branch_desc;
 editForm.value.is_active = branch.is_active;
 editForm.value.created_by = userStore.selectedUser?.id ?? 0;
 }

// Edit Branch

 // Handle Edit Submission of Role
    const EditBranch = async () => {
      if (editingID.value === null) {
        return;
      }

      try {
        console.log('Form data:', editForm.value);
        await branchesService.update(editingID.value, editForm.value);
        // Reset the form after successful submission
        form.value = {
           
          branch_name: '',
          branch_desc: '',
          is_active: '',
          created_by: 0,
        };
        closeModal();
         Swal.fire({
            title: "Branch Updated",
            text: "The branch has been update successfully.",
            icon: "success",
          });
        fetchBranch(); // Refresh the roles list after editing a role
      } catch (error) {
        console.error('Error updating role:', error);
      }
    };
  //

// Create Branch

const createBranch = async () => {
    try {
        console.log('Form data:', form.value);
        
        await branchesService.create(form.value);
        // Reset the form after successful submission
        form.value = {
           
          branch_name: '',
          branch_desc: '',
          is_active: '',
          created_by: 0,
        };
        closeModal();
        Swal.fire({
            title: "Branch Added",
            text: "The branch has been added successfully.",
            icon: "success",
          });
        fetchBranch(); // Refresh the roles list after adding a new Branch
      } catch (error) {
        console.error('Error creating Branch:', error);
      }
}

const fetchBranch = async () => {
  searching.value = true
  try {
    
    const response = await branchesService.getAll(1, searchQuery.value.trim());
    
    branch.value = response.data.map((branch: Branches) => ({
      ...branch,
      branch_name: branch.branch_name,
      branch_desc: branch.branch_desc,
      is_active : branch.is_active,
      created_by: userStore.selectedUser?.id ?? 0,
    }));
    error.value = null;
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to fetch roles';
  } finally {
    loading.value = false;
     searching.value = false
  }
}

onMounted(() => {
  fetchBranch()
})

</script>

<template>
    
      <div class="pt-8 min-h-screen border-2 border-default border-dashed rounded-base">
        
      <div class="content-center justify-center px-6 py-2 ">
            <div class="w-xs flex justify-left content-left  border  border-slate-400 dark:border-white/15 shadow-md rounded-xl h-18 p-6 mx-4 bg-slate-200 dark:bg-slate-900/50 dark:backdrop-blur-xl ">
                <h1 class="flex-none mx-2 font-bold">Branch Management </h1>
                <button @click="openAddBranchModal" type="button" class="inline-flex self-center items-center justify-center  text-white bg-brand hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-xs rounded-base w-8 h-8 focus:outline-none">
                    <svg class="w-6 h-6 text-white-400 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7 7V5"/>
                    </svg>
                </button>
            </div>
            
        </div>

      <div class="flex content-center justify-center p-6">
        <div  v-if="loading"  class="max-w-screen w-screen p-4 border border-black dark:border-white/20 divide-y divide-black rounded-base shadow-xs animate-pulse md:p-6">
                        <div class="flex items-center justify-between pb-4">
                            <div>
                                <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-24 mb-2.5"></div>
                                <div class="w-32 h-2 bg-black dark:bg-slate-700 rounded-full"></div>
                            </div>
                            <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-12"></div>
                        </div>
                        <div class="flex items-center justify-between py-4">
                            <div>
                                <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-24 mb-2.5"></div>
                                <div class="w-32 h-2 bg-black dark:bg-slate-700 rounded-full"></div>
                            </div>
                            <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-12"></div>
                        </div>
                        <div class="flex items-center justify-between py-4">
                            <div>
                                <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-24 mb-2.5"></div>
                                <div class="w-32 h-2 bg-black dark:bg-slate-700 rounded-full"></div>
                            </div>
                            <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-12"></div>
                        </div>
                        <div class="flex items-center justify-between py-4">
                            <div>
                                <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-24 mb-2.5"></div>
                                <div class="w-32 h-2 bg-black dark:bg-slate-700 rounded-full"></div>
                            </div>
                            <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-12"></div>
                        </div>
                        <div class="flex items-center justify-between py-4">
                            <div>
                                <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-24 mb-2.5"></div>
                                <div class="w-32 h-2 bg-black dark:bg-slate-700 rounded-full"></div>
                            </div>
                            <div class="h-2.5 bg-black dark:bg-slate-700 rounded-full w-12"></div>
                        </div>
                        <span class="sr-only">Loading...</span>
                    </div>
             <p v-else-if="error" style="color: red;">{{ error }}</p>
                    
                     <div v-else class="relative w-full overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
                        <div class="flex items-center justify-between flex-column flex-wrap md:flex-row space-y-4 md:space-y-0 p-4">
                            <!-- Dropdown menu -->
                            <!-- <div>
                            <button id="dropdownDefaultButton" data-dropdown-toggle="dropdown" class="inline-flex items-center justify-center text-body bg-neutral-secondary-medium box-border border border-default-medium hover:bg-neutral-tertiary-medium hover:text-heading focus:ring-4 focus:ring-neutral-tertiary shadow-xs font-medium leading-5 rounded-base text-sm px-3 py-2 focus:outline-none" type="button">
                                Action
                                <svg class="w-4 h-4 ms-1.5 -me-0.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                            </button>
                        
                            <div id="dropdown" class="z-10 hidden bg-neutral-primary-medium border border-default-medium rounded-base shadow-lg w-32">
                                <ul class="p-2 text-sm text-body font-medium" aria-labelledby="dropdownDefaultButton">
                                <li>
                                    <a href="#" class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">Reward</a>
                                </li>
                                <li>
                                    <a href="#" class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">Promote</a>
                                </li>
                                <li>
                                    <a href="#" class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">Archive</a>
                                </li>
                                <li>
                                    <a href="#" class="inline-flex items-center w-full p-2 text-fg-danger hover:bg-neutral-tertiary-medium rounded">Delete</a>
                                </li>
                                </ul>
                            </div>
                            </div> -->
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
                                        Branch Name
                                    </th>
                                    <th scope="col" class="px-6 py-3 font-medium">
                                        Branch Description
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
                                <tr v-for="brow in branch"  :key="brow.id" class="bg-neutral-primary-soft border-b border-default hover:bg-neutral-secondary-medium">
                                   
                                    <th scope="row" class="flex items-center px-6 py-4 text-heading whitespace-nowrap">
                                        <!-- <img class="w-10 h-10 rounded-full" src="" alt="Jese image"> -->
                                        <div class="ps-3">
                                            <div class="text-base font-semibold">{{ brow.branch_name }}</div>
                                           
                                        </div>  
                                    </th>
                                    <td class="px-6 py-4">
                                        {{brow.branch_desc}}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                              <div v-if="brow.is_active === 'active'" class="h-2.5 w-2.5 rounded-full bg-success me-2"></div>
                                            <div v-else class="h-2.5 w-2.5 rounded-full bg-red-500 me-2"></div>
                                            {{ brow.is_active === 'active' ? 'Active' : 'Inactive' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a  @click="openEditBranchModal(brow)" class="font-medium cursor-pointer text-fg-brand hover:underline">Edit Branch</a>
                                    </td>
                                </tr>
                                
                            </tbody>
                        </table>
                    </div>
            

          </div>
      </div>
  <Teleport to="body">
      <div
        v-if="showModal && modalfunction === 'addBranch'"
        class="fixed inset-0 z-50 flex items-center justify-center">

        <!-- Backdrop -->
        <div
          class="fixed inset-0 bg-black/50 transition-opacity"
          @click="closeModal">
        </div>

        <!-- Modal Content -->
        <div class="relative bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 z-10">

          <!-- Modal Header -->
          <div class="flex items-center justify-between mb-5">
            <div>
              <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">Add Branch</h3>
           
            </div>
            <button
              @click="closeModal"
              class="text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-200 rounded-lg p-1.5 hover:bg-gray-100 dark:hover:bg-slate-800/70">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Form -->
          
          <div class="space-y-4">

            <!-- Date (read-only) -->
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch name</label>
              <input
              v-model="form.branch_name"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch Description</label>
              <input
              v-model="form.branch_desc"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
             <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch Status</label>
              <select
                v-model="form.is_active"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="" disabled>Select Status</option>
                <option v-for="slot in statusOptions" :key="slot.value" :value="slot.value">
                  {{ slot.label }}

                </option>
                 
               
              </select>

              <div class="flex justify-end gap-3 mt-6">
                  <button
                    @click="closeModal"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-slate-200 bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 border border-gray-300 dark:border-white/15 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800/60">
                    Cancel
                  </button>
                  <button
                    @click="createBranch"
                    :disabled="!isFormValid"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Save Branch
                  </button>
              </div>
            </div>
          </div> 

        </div>
      </div>
      <div  v-else-if="showModal && modalfunction === 'editRole'"
        class="fixed inset-0 z-50 flex items-center justify-center">
        
                <div
                class="fixed inset-0 bg-black/50 transition-opacity"
                @click="closeModal">
              </div>


              <!-- Modal Content -->
              <div class="relative bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 z-10">

                  <!-- Modal Header -->
                  <div class="flex items-center justify-between mb-5">
                    <div>
                      <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">Edit Branch </h3>
                  
                    </div>
                    <button
                      @click="closeModal"
                      class="text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-200 rounded-lg p-1.5 hover:bg-gray-100 dark:hover:bg-slate-800/70">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                      </svg>
                    </button>
                  </div>

                  <!-- Form -->
                  
                  <div class="space-y-4">
                        <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch name</label>
              <input
              v-model="editForm.branch_name"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch Description</label>
              <input
              v-model="editForm.branch_desc"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
             <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch Status</label>
              <select
                v-model="editForm.is_active"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="" disabled>Select Status</option>
                <option v-for="slot in statusOptions" :key="slot.value" :value="slot.value">
                  {{ slot.label }}

                </option>
                 
               
              </select>

              <div class="flex justify-end gap-3 mt-6">
                  <button
                    @click="closeModal"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-slate-200 bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 border border-gray-300 dark:border-white/15 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800/60">
                    Cancel
                  </button>
                  <button
                    @click="EditBranch"
                    :disabled="!isFormValid"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Save Branch
                  </button>
              </div>
            </div>
                  </div> 

                </div>
        </div>

    </Teleport>
</template>