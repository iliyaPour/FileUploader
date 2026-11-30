<template>
  <div class="w-full max-w-4xl mx-auto space-y-6">
    <!-- Top Navbar -->
    <header class="bg-slate-800/80 backdrop-blur border border-slate-700 rounded-2xl p-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold">
          {{ user.username.charAt(0).toUpperCase() }}
        </div>
        <div>
          <div class="flex items-center gap-2">
            <span class="font-semibold text-white">{{ user.name }}</span>
            <span
              v-if="user.is_admin"
              class="px-2 py-0.5 text-[11px] font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30 rounded-full"
            >
              ADMIN • UNLIMITED
            </span>
            <span
              v-else
              class="px-2 py-0.5 text-[11px] font-medium bg-slate-700 text-slate-300 rounded-full"
            >
              @{{ user.username }}
            </span>
          </div>
          <p class="text-xs text-slate-400">{{ user.email }}</p>
        </div>
      </div>

      <button
        @click="$emit('logout')"
        class="px-4 py-2 text-xs font-medium text-slate-300 hover:text-white bg-slate-700/60 hover:bg-rose-600/80 rounded-xl transition cursor-pointer"
      >
        Logout
      </button>
    </header>

    <!-- Storage Quota Card -->
    <div class="bg-slate-800/80 border border-slate-700 rounded-2xl p-5">
      <div class="flex items-center justify-between text-sm mb-2">
        <span class="text-slate-300 font-medium">Storage Usage</span>
        <span v-if="user.is_admin" class="text-amber-400 font-semibold">
          {{ formatBytes(usedBytes) }} used (Unlimited Quota)
        </span>
        <span v-else class="text-slate-300">
          <strong class="text-white">{{ formatBytes(usedBytes) }}</strong> / 500 MB
        </span>
      </div>
      <div v-if="!user.is_admin" class="w-full h-2.5 bg-slate-900 rounded-full overflow-hidden">
        <div
          class="h-full transition-all duration-300 rounded-full"
          :class="quotaPercentage > 85 ? 'bg-rose-500' : 'bg-indigo-500'"
          :style="{ width: `${Math.min(100, quotaPercentage)}%` }"
        ></div>
      </div>
    </div>

    <!-- Upload Box -->
    <div class="bg-slate-800/80 border border-slate-700 rounded-2xl p-6">
      <h2 class="text-lg font-semibold text-white mb-4">Upload New File</h2>

      <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop"
        @click="$refs.fileInput.click()"
        :class="isDragging ? 'border-indigo-400 bg-indigo-500/10' : 'border-slate-600 hover:border-indigo-500/60 bg-slate-900/50'"
        class="border-2 border-dashed rounded-2xl p-8 text-center transition cursor-pointer"
      >
        <input ref="fileInput" type="file" class="hidden" @change="handleFileSelect" />
        <div v-if="!selectedFile">
          <p class="text-slate-200 font-medium">Drag & drop your file here, or click to browse</p>
          <p class="text-xs text-slate-400 mt-1">
            {{ user.is_admin ? 'No file size limit for administrators' : 'Maximum total quota: 500 MB • Auto-deletes within 24 hours' }}
          </p>
        </div>
        <div v-else class="space-y-1">
          <p class="text-indigo-400 font-semibold break-all">{{ selectedFile.name }}</p>
          <p class="text-xs text-slate-400">{{ formatBytes(selectedFile.size) }}</p>
        </div>
      </div>

      <!-- Expiration & Upload Button -->
      <div class="mt-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <label class="text-xs font-medium text-slate-300 whitespace-nowrap">Auto-delete after:</label>
          <select
            v-model="expiresIn"
            class="bg-slate-900 border border-slate-700 text-white text-sm rounded-xl px-3 py-2 focus:outline-none focus:border-indigo-500"
          >
            <option :value="15">15 Minutes</option>
            <option :value="60">1 Hour</option>
            <option :value="360">6 Hours</option>
            <option :value="720">12 Hours</option>
            <option :value="1440">24 Hours (Max)</option>
            <template v-if="user.is_admin">
              <option :value="10080">7 Days (Admin)</option>
              <option :value="43200">30 Days (Admin)</option>
              <option :value="null">Never / Permanent (Admin)</option>
            </template>
          </select>
        </div>

        <button
          @click="uploadFile"
          :disabled="!selectedFile || uploading"
          class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-40 text-white font-medium text-sm rounded-xl transition cursor-pointer"
        >
          {{ uploading ? `Uploading ${uploadProgress}%...` : 'Upload File' }}
        </button>
      </div>

      <!-- Upload Progress Bar -->
      <div v-if="uploading" class="mt-4">
        <div class="w-full h-2 bg-slate-900 rounded-full overflow-hidden">
          <div class="h-full bg-emerald-500 transition-all duration-150" :style="{ width: `${uploadProgress}%` }"></div>
        </div>
      </div>

      <!-- Feedback Message -->
      <div v-if="uploadError" class="mt-4 p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
        {{ uploadError }}
      </div>
    </div>

    <!-- Uploaded Files List -->
    <div class="bg-slate-800/80 border border-slate-700 rounded-2xl p-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-white">Your Active Files ({{ files.length }})</h2>
        <button @click="fetchFiles" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">Refresh</button>
      </div>

      <div v-if="loadingFiles" class="text-center py-8 text-slate-400 text-sm">Loading your files...</div>

      <div v-else-if="files.length === 0" class="text-center py-8 text-slate-400 text-sm">
        No active files yet. Upload a file above to get a shareable link.
      </div>

      <div v-else class="space-y-3">
        <div
          v-for="file in files"
          :key="file.uuid"
          class="bg-slate-900/80 border border-slate-700/80 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
          <div class="min-w-0">
            <p class="text-sm font-medium text-white truncate" :title="file.original_name">{{ file.original_name }}</p>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400 mt-1">
              <span>{{ formatBytes(file.file_size) }}</span>
              <span>•</span>
              <span v-if="file.expires_at" class="text-amber-300/90">
                Expires: {{ formatDate(file.expires_at) }}
              </span>
              <span v-else class="text-emerald-400">Permanent (No expiration)</span>
            </div>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <button
              @click="copyLink(file)"
              class="px-3 py-1.5 text-xs font-medium rounded-lg border transition cursor-pointer"
              :class="copiedUuid === file.uuid
                ? 'bg-emerald-500/20 border-emerald-500/40 text-emerald-300'
                : 'bg-slate-800 border-slate-600 text-slate-200 hover:border-indigo-400'"
            >
              {{ copiedUuid === file.uuid ? 'Copied!' : 'Copy Link' }}
            </button>

            <button
              @click="deleteFile(file.uuid)"
              :disabled="deletingUuid === file.uuid"
              class="px-3 py-1.5 text-xs font-medium rounded-lg bg-rose-500/10 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 transition cursor-pointer"
            >
              {{ deletingUuid === file.uuid ? 'Deleting...' : 'Delete' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../api';

const props = defineProps({
  user: { type: Object, required: true },
});

defineEmits(['logout']);

const files = ref([]);
const loadingFiles = ref(true);
const selectedFile = ref(null);
const isDragging = ref(false);
const expiresIn = ref(60); // Default 1 hour
const uploading = ref(false);
const uploadProgress = ref(0);
const uploadError = ref('');
const copiedUuid = ref(null);
const deletingUuid = ref(null);

const usedBytes = computed(() => {
  return files.value.reduce((sum, file) => sum + Number(file.file_size), 0);
});

const quotaPercentage = computed(() => {
  const max = 500 * 1024 * 1024;
  return (usedBytes.value / max) * 100;
});

const formatBytes = (bytes) => {
  if (!bytes || bytes === 0) return '0 B';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return `${parseFloat((bytes / Math.pow(k, i)).toFixed(2))} ${sizes[i]}`;
};

const formatDate = (isoString) => {
  return new Date(isoString).toLocaleString([], {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const fetchFiles = async () => {
  loadingFiles.value = true;
  try {
    const { data } = await api.get('/files');
    files.value = data.files;
  } catch (err) {
    console.error('Failed to load files', err);
  } finally {
    loadingFiles.value = false;
  }
};

const handleFileSelect = (event) => {
  const file = event.target.files[0];
  if (file) {
    selectedFile.value = file;
    uploadError.value = '';
  }
};

const handleDrop = (event) => {
  isDragging.value = false;
  const file = event.dataTransfer.files[0];
  if (file) {
    selectedFile.value = file;
    uploadError.value = '';
  }
};

const uploadFile = async () => {
  if (!selectedFile.value) return;

  uploading.value = true;
  uploadProgress.value = 0;
  uploadError.value = '';

  const formData = new FormData();
  formData.append('file', selectedFile.value);
  if (expiresIn.value !== null) {
    formData.append('expires_in', expiresIn.value);
  }

  try {
    const { data } = await api.post('/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (progressEvent) => {
        if (progressEvent.total) {
          uploadProgress.value = Math.round((progressEvent.loaded * 100) / progressEvent.total);
        }
      },
    });

    files.value.unshift(data.file);
    selectedFile.value = null;
  } catch (err) {
    uploadError.value = err.response?.data?.message || 'Upload failed. Please check file size or connection.';
  } finally {
    uploading.value = false;
  }
};

const copyLink = async (file) => {
  try {
    await navigator.clipboard.writeText(file.share_url);
    copiedUuid.value = file.uuid;
    setTimeout(() => {
      if (copiedUuid.value === file.uuid) copiedUuid.value = null;
    }, 2000);
  } catch {
    prompt('Copy this link:', file.share_url);
  }
};

const deleteFile = async (uuid) => {
  deletingUuid.value = uuid;
  try {
    await api.delete(`/files/${uuid}`);
    files.value = files.value.filter((f) => f.uuid !== uuid);
  } catch (err) {
    alert(err.response?.data?.message || 'Failed to delete file.');
  } finally {
    deletingUuid.value = null;
  }
};

onMounted(fetchFiles);
</script>