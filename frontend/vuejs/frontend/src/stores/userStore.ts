import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { Axios } from 'axios'
import axiosInstance from '@/lib/axios';
export interface UserDetails {
  id: number
  name: string
  email: string
  role_id: string | number
  branch_id: string | number
}

export interface UserData {
  id: number
  name: string
  email: string
  roles: string[]
  permissions: string[]
  user: UserDetails
}

export const useUserStore = defineStore('user', () => {
  const selectedUser = ref<UserData | null>(null)

  const roles = computed(() => selectedUser.value?.roles ?? [])
  const permissions = computed(() => selectedUser.value?.permissions ?? [])
  const loggedUser = computed(() => selectedUser.value?.user ?? null)

  function setUser(user: UserData) {
    selectedUser.value = user
  }

  function clearUser() {
    selectedUser.value = null
    roles.value == null
    permissions.value == null
    loggedUser.value == null

  }
  async function fetchUser() {
  const { data } = await axiosInstance.get('/user')
  setUser(data)
}

  return { selectedUser, roles, permissions, loggedUser, setUser, clearUser }
})