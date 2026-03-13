<template>
  <div class="min-h-screen bg-zinc-950 text-zinc-100 flex">
    <!-- Left: Decorative Panel (hidden on mobile) -->
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-zinc-900 items-center justify-center">
      <!-- Animated gradient orbs -->
      <div class="absolute inset-0">
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-zinc-800/40 rounded-full blur-3xl animate-pulse" />
        <div class="absolute bottom-1/4 right-1/4 w-80 h-80 bg-zinc-700/30 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s" />
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-zinc-600/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s" />
      </div>
      <!-- Grid pattern overlay -->
      <div class="absolute inset-0 opacity-[0.03]" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot;%3E%3Cpath d=&quot;M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')" />
      <!-- Content -->
      <div class="relative z-10 px-16 text-center max-w-md">
        <div class="w-16 h-16 rounded-2xl bg-zinc-800 border border-zinc-700 flex items-center justify-center mx-auto mb-8">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-zinc-300">
            <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
          </svg>
        </div>
        <h2 class="text-3xl font-bold tracking-tight text-zinc-100 mb-3">Take control of your money</h2>
        <p class="text-zinc-400 text-base leading-relaxed">Track expenses, set budgets, and gain insights into your spending habits — all in one place.</p>
        <!-- Feature chips -->
        <div class="mt-10 flex flex-wrap gap-2 justify-center">
          <span class="px-3 py-1.5 rounded-full bg-zinc-800/80 border border-zinc-700/50 text-xs text-zinc-400">Budget Tracking</span>
          <span class="px-3 py-1.5 rounded-full bg-zinc-800/80 border border-zinc-700/50 text-xs text-zinc-400">Analytics</span>
          <span class="px-3 py-1.5 rounded-full bg-zinc-800/80 border border-zinc-700/50 text-xs text-zinc-400">Recurring Bills</span>
          <span class="px-3 py-1.5 rounded-full bg-zinc-800/80 border border-zinc-700/50 text-xs text-zinc-400">Multi-Currency</span>
        </div>
      </div>
    </div>

    <!-- Right: Auth Form -->
    <div class="flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-8">
      <div class="w-full max-w-sm">
        <!-- Logo & title (mobile + desktop) -->
        <div class="text-center mb-8">
          <div class="w-12 h-12 rounded-xl bg-zinc-800 border border-zinc-700/50 flex items-center justify-center mx-auto mb-4 lg:hidden">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-zinc-300">
              <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
          </div>
          <h1 class="text-xl font-bold tracking-tight text-zinc-100">Smart Expense Tracker</h1>
          <p class="text-sm text-zinc-500 mt-1">
            <template v-if="$route.name === 'login'">Welcome back. Sign in to continue.</template>
            <template v-else-if="$route.name === 'register'">Create an account to get started.</template>
            <template v-else-if="$route.name === 'forgot-password'">We'll send you a reset link.</template>
            <template v-else>Set your new password.</template>
          </p>
        </div>
        <!-- Form card -->
        <div class="bg-zinc-900/80 backdrop-blur border border-zinc-800 rounded-2xl p-6 shadow-xl shadow-black/20">
          <router-view />
        </div>
        <!-- Footer -->
        <p class="text-center text-xs text-zinc-600 mt-6">&copy; {{ new Date().getFullYear() }} Smart Expense Tracker</p>
      </div>
    </div>
  </div>
</template>
