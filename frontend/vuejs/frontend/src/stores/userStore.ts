import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface UserData {
  id: number
  name: string
}

export const useUserStore = defineStore('user', () => {
  const selectedUser = ref<UserData | null>(null)

  function setUser(user: UserData) {
    selectedUser.value = user
  }

  return { selectedUser, setUser }
})