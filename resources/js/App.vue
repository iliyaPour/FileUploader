<template>
  <div class="min-h-screen bg-slate-900 text-slate-100 flex flex-col items-center justify-center p-4 sm:p-8">
    <div v-if="checkingAuth" class="text-slate-400 text-sm">Loading application...</div>

    <AuthForm
      v-else-if="!user"
      @authenticated="handleAuthenticated"
    />

    <Dashboard
      v-else
      :user="user"
      @logout="handleLogout"
    />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from './api';
import AuthForm from './components/AuthForm.vue';
import Dashboard from './components/Dashboard.vue';

const user = ref(null);
const checkingAuth = ref(true);

const checkSession = async () => {
  const token = localStorage.getItem('auth_token');
  if (!token) {
    checkingAuth.value = false;
    return;
  }

  try {
    const { data } = await api.get('/me');
    user.value = data.user;
  } catch {
    localStorage.removeItem('auth_token');
    user.value = null;
  } finally {
    checkingAuth.value = false;
  }
};

const handleAuthenticated = (authenticatedUser) => {
  user.value = authenticatedUser;
};

const handleLogout = async () => {
  try {
    await api.post('/logout');
  } catch {
    // Ignore errors if token already expired
  } finally {
    localStorage.removeItem('auth_token');
    user.value = null;
  }
};

onMounted(checkSession);
</script>