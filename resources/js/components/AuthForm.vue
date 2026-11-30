<template>
  <div class="w-full max-w-md bg-slate-800/90 backdrop-blur border border-slate-700 rounded-2xl p-8 shadow-2xl">
    <div class="text-center mb-6">
      <h1 class="text-2xl font-bold text-indigo-400">Ephemeral Uploader</h1>
      <p class="text-slate-400 text-sm mt-1">
        {{ isLogin ? 'Sign in to manage your temporary files' : 'Create an account (500 MB free quota)' }}
      </p>
    </div>

    <!-- Toggle Tabs -->
    <div class="grid grid-cols-2 bg-slate-900 p-1 rounded-xl mb-6">
      <button
        type="button"
        @click="switchMode(true)"
        :class="isLogin ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white'"
        class="py-2 text-sm font-medium rounded-lg transition cursor-pointer"
      >
        Login
      </button>
      <button
        type="button"
        @click="switchMode(false)"
        :class="!isLogin ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white'"
        class="py-2 text-sm font-medium rounded-lg transition cursor-pointer"
      >
        Register
      </button>
    </div>

    <!-- Error Alert -->
    <div v-if="errorMessage" class="mb-4 p-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
      {{ errorMessage }}
    </div>

    <form @submit.prevent="handleSubmit" class="space-y-4">
      <div v-if="!isLogin">
        <label class="block text-xs font-medium text-slate-300 mb-1">Full Name</label>
        <input
          v-model="form.name"
          type="text"
          required
          placeholder="Iliya Pourzanjani"
          class="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500"
        />
      </div>

      <div v-if="!isLogin">
        <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
        <input
          v-model="form.username"
          type="text"
          required
          placeholder="iliya_dev"
          class="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500"
        />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-300 mb-1">
          {{ isLogin ? 'Username or Email' : 'Email Address' }}
        </label>
        <input
          v-model="form.loginOrEmail"
          :type="isLogin ? 'text' : 'email'"
          required
          :placeholder="isLogin ? 'admin or user@example.com' : 'user@example.com'"
          class="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500"
        />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-300 mb-1">Password</label>
        <input
          v-model="form.password"
          type="password"
          required
          placeholder="••••••••"
          class="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500"
        />
      </div>

      <div v-if="!isLogin">
        <label class="block text-xs font-medium text-slate-300 mb-1">Confirm Password</label>
        <input
          v-model="form.password_confirmation"
          type="password"
          required
          placeholder="••••••••"
          class="w-full px-3.5 py-2.5 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500"
        />
      </div>

      <button
        type="submit"
        :disabled="loading"
        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-medium rounded-xl text-sm transition cursor-pointer mt-2"
      >
        {{ loading ? 'Please wait...' : (isLogin ? 'Sign In' : 'Create Account') }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import api from '../api';

const emit = defineEmits(['authenticated']);

const isLogin = ref(true);
const loading = ref(false);
const errorMessage = ref('');

const form = reactive({
  name: '',
  username: '',
  loginOrEmail: '',
  password: '',
  password_confirmation: '',
});

const switchMode = (loginMode) => {
  isLogin.value = loginMode;
  errorMessage.value = '';
};

const handleSubmit = async () => {
  loading.value = true;
  errorMessage.value = '';

  try {
    const endpoint = isLogin.value ? '/login' : '/register';
    const payload = isLogin.value
      ? { login: form.loginOrEmail, password: form.password }
      : {
          name: form.name,
          username: form.username,
          email: form.loginOrEmail,
          password: form.password,
          password_confirmation: form.password_confirmation,
        };

    const { data } = await api.post(endpoint, payload);
    localStorage.setItem('auth_token', data.token);
    emit('authenticated', data.user);
  } catch (err) {
    if (err.response?.data?.errors) {
      const firstError = Object.values(err.response.data.errors)[0][0];
      errorMessage.value = firstError;
    } else {
      errorMessage.value = err.response?.data?.message || 'Authentication failed.';
    }
  } finally {
    loading.value = false;
  }
};
</script>