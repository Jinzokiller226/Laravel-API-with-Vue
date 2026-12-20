<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { AxiosError } from 'axios';
import {  ref,onMounted,computed,watch } from 'vue';
import { useUserStore } from '@/stores/userStore';
import { Users ,UsersPayload, ApiResponse } from '@/types/user';
import Swal from 'sweetalert2';
import { storeToRefs } from 'pinia'
interface User {
  id: number
  name: string
  email: string
  is_active: string
  role_id: number | null
  branch_id: number | null
  branch_name?: string | null
  role_name? : string | null

}

interface Roles{
    id: number
    name: string
}
interface Branches{
    id: number
    branch_name: string
}

const unwrap = <T,>(payload: any): T[] => {
  const list = Array.isArray(payload) ? payload : payload?.data
  return Array.isArray(list) ? list.filter(Boolean) : []
}
const statusOptions = [
  { value: '1', label: 'Active' },
  { value: '0', label: 'Inactive' },
]

const users = ref<User[]>([])
const roles = ref<Roles[]>([])
const branches = ref<Branches[]>([])
const editingID = ref<number | null>(null);

const searchQuery = ref('');
const searching = ref(false);
const loading = ref<boolean>(true);
const error = ref<string | null>(null);
const showModal = ref(false);
const modalfunction = ref<string | null>(null);
const userStore = useUserStore();
// Form 
const editForm = ref<Users>({
  id: 0,
  name: '',
  email: '',
  is_active: '',
  role_id: 0,
  branch_id: 0,
  created_by: userStore.selectedUser?.id ?? 0,
});

const form  = ref<UsersPayload> ({
  
  name: '',
  email: '',
  is_active: '',
  role_id: null,
  branch_id: null,
  created_by: userStore.selectedUser?.id ?? 0,
 });

const isFormValid = computed(() => {
  
  return users.value.some((user) => user.name) 
  && users.value.some((user) => user.email) 
  && users.value.some((user) => user.is_active)
 
});

// Modal functions
function openUserModal() {
    
  showModal.value = true;
  modalfunction.value = 'addUser';
    fetchRoles();
    fetchBranches();
    form.value = {
      
        name: '',
        email: '',
        is_active: '',
        role_id: null,
        branch_id: null,
        created_by: userStore.selectedUser?.id ?? 0,
        };
}
function openEditUserModal(user: User) {
  showModal.value = true;
  modalfunction.value = 'editUser';
  console.log('Editing user:', user);
  // Populate the form with the selected user's data
  editingID.value = user.id;
  editForm.value.id = editingID.value;
  editForm.value.name = user.name;
  editForm.value.email = user.email;
  editForm.value.is_active = user.is_active;
  editForm.value.role_id = user.role_id ?? 0;
  editForm.value.branch_id = user.branch_id ?? 0;
  editForm.value.created_by = userStore.selectedUser?.id ?? 0;
 }

function closeModal() {
  showModal.value = false;
  modalfunction.value = null;
}





const createUser = async () => {
  try {
    

    const response = await axiosInstance.post('/users', form.value)
    console.log('User created:', response.data)
    
    // Optionally, you can fetch the updated list of users after creating a new user
    await fetchUsers()
    closeModal() 
     Swal.fire({
      title: "User Added",
      text: "The user has been added successfully. The Password will be sent to the user email.",
      icon: "success",
    });
    // Close the modal after successful creation
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to create user'
  }
}

const editUser = async () => {
  try {
    if (editingID.value === null) {
      throw new Error('No user selected for editing')
    }

    const response = await axiosInstance.put(`/users/${editingID.value}`, editForm.value)
    console.log('User updated:', response.data)
       
    // Optionally, you can fetch the updated list of users after editing a user
    await fetchUsers()
    closeModal() // Close the modal after successful update
     Swal.fire({
      title: "User Updated",
      text: "The user has been updated successfully.",
      icon: "success",
    });
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to update user'
  }
}

const user_branch_id = computed(() => userStore.loggedUser?.branch_id)
const checkRole = computed(() => userStore.loggedUser?.role_id)


const fetchRoles = async () => {
  try {
    const response = await axiosInstance.get<Roles[]>('/roles')
    const list = unwrap<Roles>(response.data)
       if (Number(checkRole.value) === 1) {
      roles.value = list
    } else {
      roles.value = list.filter(
        u => String(u.id) === String(checkRole.value)
      )
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to parse JSON'
  }
}

const fetchBranches = async () => {
  try {
    const response = await axiosInstance.get<Branches[]>('/branches')
    const list  = unwrap<Branches>(response.data)
      if (Number(checkRole.value) === 1) {
      branches.value = list
    } else {
      branches.value = list.filter(
        u => String(u.id) === String(user_branch_id.value)
      )
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to parse JSON'
  }
}

const fetchUsers = async () => {
  loading.value = true
  try {
    const response = await axiosInstance.get<ApiResponse<User[]>>('/users')
    const list = unwrap<User>(response.data)

    if (Number(checkRole.value) === 1) {
      users.value = list
    } else {
      users.value = list.filter(
        u => String(u.branch_id) === String(user_branch_id.value)
      )
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to parse JSON'
  } finally {
    loading.value = false
  }
}



 watch(
  () => userStore.loggedUser,
  (u) => { if (u) fetchUsers() },
  { immediate: true }
)


  

</script>

<template>
    
      <div class="pt-8 min-h-screen border-2 border-default border-dashed rounded-base">
        
      <div class="content-center justify-center px-6 py-2 ">
            <div class="w-xs flex justify-left content-left  border  border-slate-400 dark:border-white/15 shadow-md rounded-xl h-18 p-6 mx-4 bg-slate-200 dark:bg-slate-900/50 dark:backdrop-blur-xl ">
                <h1 class="flex-none mx-2 font-bold">Users Management </h1>
                <button @click="openUserModal" type="button" class="inline-flex self-center items-center justify-center  text-white bg-brand hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-xs rounded-base w-8 h-8 focus:outline-none">
                    <svg class="w-6 h-6 text-white-400 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7 7V5"/>
                    </svg>
                </button>
            </div>
            
        </div>

      <div class="flex content-center justify-center p-10">
          <!-- <p v-if="loading">Loading data...</p> -->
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
                            
                            <label for="input-group-1" class="sr-only">Search</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                                    <svg class="w-4 h-4 text-body" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/></svg>
                                </div>
                                <input type="text" id="input-group-1" class="block w-full max-w-96 ps-9 pe-3 py-2 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body" placeholder="Search">
                            </div>
                        </div>
                                <table class="w-full text-sm text-left rtl:text-right text-body table-auto">
                                  <thead class="text-sm text-body bg-neutral-secondary-medium border-b border-t border-default-medium">
                                    <tr>
                                      <th scope="col" class="px-6 py-3 font-medium">Name</th>
                                      <th scope="col" class="px-6 py-3 font-medium">Email</th>
                                      <th scope="col" class="px-6 py-3 font-medium">Role</th>
                                      <th scope="col" class="px-6 py-3 font-medium">Branch</th>
                                      <th scope="col" class="px-6 py-3 font-medium">Status</th>
                                      <th scope="col" class="px-6 py-3 font-medium">Action</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <tr
                                      v-for="user in users"
                                      :key="user.id"
                                      class="bg-neutral-primary-soft border-b border-default hover:bg-neutral-secondary-medium"
                                    >
                                      <td class="px-6 py-4 text-heading whitespace-nowrap">
                                        <div class="text-base font-semibold">{{ user.name }}</div>
                                      </td>
                                      <td class="px-6 py-4">{{ user.email }}</td>
                                      <td class="px-6 py-4">{{ user.role_name || 'No Role' }}</td>
                                      <td class="px-6 py-4">{{ user.branch_name || 'No Branch' }}</td>
                                      <td class="px-6 py-4">
                                        <div class="flex items-center">
                                          <div
                                            class="h-2.5 w-2.5 rounded-full me-2"
                                            :class="user.is_active === '1' ? 'bg-success' : 'bg-red-500'"
                                          ></div>
                                          {{ user.is_active === '1' ? 'Active' : 'Inactive' }}
                                        </div>
                                      </td>
                                      <td class="px-6 py-4">
                                        <a  @click="openEditUserModal(user)" class="font-medium cursor-pointer text-fg-brand hover:underline">Edit user</a>
                                      </td>
                                    </tr>
                                  </tbody>
                                </table>
                    </div>
            

          </div>
      </div>
  

      <Teleport to="body">
            <div
        v-if="showModal && modalfunction === 'addUser'"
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
              <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">Add User</h3>
           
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
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Name</label>
              <input
              v-model="form.name"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Email</label>
              <input
              v-model="form.email"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
             <div>
             
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Role</label>
              <select
                v-model="form.role_id"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Role</option>
                <option class="rounded-lg" v-for="roleBox in roles" key="roleBox.id" :value="roleBox.id">
                  {{
                    roleBox.name || null}}
                </option>
                 
               
              </select>

             
            </div>
            
            <div>
             
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch</label>
              <select
                v-model="form.branch_id"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Branch</option>
                <option class="rounded-lg" v-for="branch in branches" key="branch.id" :value="branch.id"> 
                  {{ branch.branch_name || null}}
                </option>
                 
               
              </select>

             
            </div>
            <div>
                 <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Status</label>
              <select
                v-model="form.is_active"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Status</option>
                <option class="rounded-lg" v-for="slot in statusOptions" :key="slot.value" :value="slot.value">
                  {{ slot.label }}

                </option>
                 
               
              </select>
            </div>
             <div class="flex justify-end gap-3 mt-6">
                  <button
                    @click="closeModal"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-slate-200 bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 border border-gray-300 dark:border-white/15 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800/60">
                    Cancel
                  </button>
                  <button
                    @click="createUser"
                    :disabled="!isFormValid"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Save User
                  </button>
              </div>
          </div> 

        </div>
      </div>
        <div
        v-if="showModal && modalfunction === 'editUser'"
        class="fixed inset-0 z-50 flex items-center justify-center">
                <div
                class="fixed inset-0 bg-black/50 transition-opacity"
                @click="closeModal">
              </div>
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
              <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">Edit User</h3>
           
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
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Name</label>
              <input
              v-model="editForm.name"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Email</label>
              <input
              v-model="editForm.email"
                type="text"
                class="w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 bg-gray-50 dark:bg-slate-800/60 text-gray-600 dark:text-slate-300 text-sm" />
            </div>
             <div>
             
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Role</label>
              <select
                v-model="editForm.role_id"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Role</option>
                <option class="rounded-lg" v-for="roleBox in roles" key="roleBox.id" :value="roleBox.id">
                  {{ roleBox.name || null}}
                </option>
                 
               
              </select>

             
            </div>
            
            <div>
             
              <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">Branch</label>
              <select
                v-model="editForm.branch_id"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Branch</option>
                <option class="rounded-lg" v-for="branch in branches" key="branch.id" :value="branch.id"> 
                  {{ branch.branch_name || null}}
                </option>
                 
               
              </select>

             
            </div>
            <div>
                 <label class="block text-sm font-medium text-gray-700 dark:text-slate-200 mb-1">User Status</label>
              <select
                v-model="editForm.is_active"
                class=" select-rounded w-full border border-gray-300 dark:border-white/15 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option class="rounded-lg" value="" disabled>Select Status</option>
                <option class="rounded-lg" v-for="slot in statusOptions" :key="slot.value" :value="slot.value">
                  {{ slot.label }}

                </option>
                 
               
              </select>
            </div>
             <div class="flex justify-end gap-3 mt-6">
                  <button
                    @click="closeModal"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-slate-200 bg-white dark:bg-slate-900/75 dark:backdrop-blur-xl dark:border-white/10 border border-gray-300 dark:border-white/15 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800/60">
                    Cancel
                  </button>
                  <button
                    @click="editUser"
                    :disabled="!isFormValid"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Save User
                  </button>
              </div>
          </div> 

        </div>
        </div>
      </Teleport>
</template>

<style>
.select-rounded,
.select-rounded::picker(select) {
  appearance: base-select;
}

.select-rounded::picker(select) {
  /* open below the select, same width */
  position-area: bottom;
  width: anchor-size(width);
  margin: 0.25rem 0 0;
  position-try-fallbacks: none;

  border: 1px solid #d1d5db;
  border-radius: 0.75rem;
  padding: 0.25rem;
  background: #fff;
  box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1);
}

.select-rounded option {
  border-radius: 0.5rem;
  padding: 0.5rem 0.75rem;
}
.select-rounded option:hover,
.select-rounded option:checked {
  background: #eff6ff;
}
</style>