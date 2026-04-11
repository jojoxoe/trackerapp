<template>
  <div class="fixed right-4 sm:right-6 z-[60] flex flex-col items-end" :class="containerBottomClass">
    <transition
      enter-active-class="transition-all duration-200 ease-out"
      enter-from-class="opacity-0 translate-y-2 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition-all duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-y-2 scale-95"
    >
      <section
        v-if="isOpen"
        class="calculator-panel mb-3 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-zinc-700/70 bg-zinc-900/95 text-zinc-100 shadow-2xl shadow-black/40 backdrop-blur"
        aria-label="Mini calculator"
        @dblclick.prevent
      >
        <header class="flex items-center justify-between border-b border-zinc-800 px-4 py-3">
          <p class="text-sm font-semibold tracking-wide">Mini Calculator</p>
          <button
            type="button"
            class="rounded-md p-1.5 text-zinc-400 transition-colors hover:bg-zinc-800 hover:text-zinc-100"
            @click="isOpen = false"
            aria-label="Close calculator"
          >
            <AppIcon name="x" :size="16" />
          </button>
        </header>

        <div class="px-4 pt-3 pb-4">
          <div class="mb-3 rounded-xl border border-zinc-800 bg-zinc-950 px-3 py-2">
            <p class="h-5 text-right text-xs text-zinc-500">{{ expressionDisplay }}</p>
            <p class="mt-1 text-right text-2xl font-semibold tracking-tight">{{ displayValue }}</p>
          </div>

          <div class="mb-3 flex items-center justify-between gap-2">
            <p class="text-xs text-zinc-500">Use result in amount field</p>
            <button
              type="button"
              class="h-8 rounded-md border border-zinc-700 bg-zinc-800 px-3 text-xs font-semibold text-zinc-100 transition-colors hover:bg-zinc-700"
              @click="sendToAmountField"
            >
              Use
            </button>
          </div>

          <div class="grid grid-cols-4 gap-2">
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800/70 text-sm font-semibold text-zinc-300 transition-colors hover:bg-zinc-700" @click="clearAll">AC</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800/70 text-sm font-semibold text-zinc-300 transition-colors hover:bg-zinc-700" @click="toggleSign">+/-</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800/70 text-sm font-semibold text-zinc-300 transition-colors hover:bg-zinc-700" @click="applyPercent">%</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800 text-sm font-semibold text-amber-300 transition-colors hover:bg-zinc-700" @click="applyOperator('/')">/</button>

            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('7')">7</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('8')">8</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('9')">9</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800 text-sm font-semibold text-amber-300 transition-colors hover:bg-zinc-700" @click="applyOperator('*')">x</button>

            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('4')">4</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('5')">5</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('6')">6</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800 text-sm font-semibold text-amber-300 transition-colors hover:bg-zinc-700" @click="applyOperator('-')">-</button>

            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('1')">1</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('2')">2</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('3')">3</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-800 text-sm font-semibold text-amber-300 transition-colors hover:bg-zinc-700" @click="applyOperator('+')">+</button>

            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDigit('0')">0</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="appendDecimal">.</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-zinc-900 text-sm font-semibold text-zinc-100 transition-colors hover:bg-zinc-800" @click="backspace">DEL</button>
            <button type="button" class="h-11 rounded-lg border border-zinc-800 bg-amber-400 text-sm font-semibold text-zinc-950 transition-colors hover:bg-amber-300" @click="calculate">=</button>
          </div>
        </div>
      </section>
    </transition>

    <button
      v-show="!chatPanelOpen"
      type="button"
      class="calculator-toggle group flex h-12 w-12 items-center justify-center rounded-full border border-zinc-700 bg-zinc-900 text-zinc-100 shadow-xl shadow-black/40 transition-all hover:scale-105 hover:bg-zinc-800"
      @click="isOpen = !isOpen"
      @dblclick.prevent
      aria-label="Toggle mini calculator"
    >
      <AppIcon name="calculator" :size="20" class="transition-transform group-hover:rotate-6" />
    </button>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'

const route = useRoute()

const isOpen = ref(false)
const chatPanelOpen = ref(false)
const displayValue = ref('0')
const firstOperand = ref(null)
const pendingOperator = ref(null)
const waitingForSecondOperand = ref(false)
const expressionDisplay = ref('')

const maxLength = 14
const amountFieldIds = ['tx-amount', 'bud-amount', 'rec-amount']

const containerBottomClass = computed(() => {
  return route.meta.auth ? 'bottom-[5.25rem] sm:bottom-6' : 'bottom-4 sm:bottom-6'
})

watch(isOpen, (open) => {
  notifyCalculatorVisibility(open)

  if (open) {
    notifyFloatingToolOpened('calculator')
  }
})

onMounted(() => {
  window.addEventListener('floating-tool-opened', handleFloatingToolOpened)
  window.addEventListener('floating-chat-visibility', handleChatVisibility)
})

onBeforeUnmount(() => {
  window.removeEventListener('floating-tool-opened', handleFloatingToolOpened)
  window.removeEventListener('floating-chat-visibility', handleChatVisibility)
})

function notifyFloatingToolOpened(tool) {
  window.dispatchEvent(new CustomEvent('floating-tool-opened', {
    detail: { tool },
  }))
}

function notifyCalculatorVisibility(open) {
  window.dispatchEvent(new CustomEvent('floating-calculator-visibility', {
    detail: { open },
  }))
}

function handleFloatingToolOpened(event) {
  const openedTool = event?.detail?.tool

  if (openedTool !== 'calculator' && isOpen.value) {
    isOpen.value = false
  }
}

function handleChatVisibility(event) {
  chatPanelOpen.value = Boolean(event?.detail?.open)
}

function appendDigit(digit) {
  if (displayValue.value === 'Error') {
    clearAll()
  }

  if (waitingForSecondOperand.value) {
    displayValue.value = digit
    waitingForSecondOperand.value = false
    return
  }

  if (displayValue.value === '0') {
    displayValue.value = digit
    return
  }

  if (displayValue.value.length < maxLength) {
    displayValue.value += digit
  }
}

function appendDecimal() {
  if (displayValue.value === 'Error') {
    clearAll()
  }

  if (waitingForSecondOperand.value) {
    displayValue.value = '0.'
    waitingForSecondOperand.value = false
    return
  }

  if (!displayValue.value.includes('.')) {
    displayValue.value += '.'
  }
}

function applyOperator(nextOperator) {
  const inputValue = parseFloat(displayValue.value)

  if (Number.isNaN(inputValue)) {
    return
  }

  if (firstOperand.value === null) {
    firstOperand.value = inputValue
  } else if (pendingOperator.value && !waitingForSecondOperand.value) {
    const nextValue = performCalculation(pendingOperator.value, firstOperand.value, inputValue)

    if (nextValue === null) {
      showError()
      return
    }

    firstOperand.value = nextValue
    displayValue.value = formatNumber(nextValue)
  }

  pendingOperator.value = nextOperator
  waitingForSecondOperand.value = true
  expressionDisplay.value = `${formatNumber(firstOperand.value)} ${nextOperator}`
}

function calculate() {
  if (!pendingOperator.value || waitingForSecondOperand.value) {
    return
  }

  const secondOperand = parseFloat(displayValue.value)
  const result = performCalculation(pendingOperator.value, firstOperand.value, secondOperand)

  if (result === null) {
    showError()
    return
  }

  expressionDisplay.value = `${formatNumber(firstOperand.value)} ${pendingOperator.value} ${formatNumber(secondOperand)} =`
  displayValue.value = formatNumber(result)
  firstOperand.value = null
  pendingOperator.value = null
  waitingForSecondOperand.value = true
}

function applyPercent() {
  if (displayValue.value === 'Error') {
    clearAll()
  }

  const current = parseFloat(displayValue.value)

  if (Number.isNaN(current)) {
    return
  }

  let result = current / 100

  if (firstOperand.value !== null && pendingOperator.value) {
    const operandText = formatNumber(current)

    if (pendingOperator.value === '*') {
      const computed = firstOperand.value * result

      expressionDisplay.value = `${formatNumber(firstOperand.value)} * ${operandText}% =`
      displayValue.value = formatNumber(computed)
      firstOperand.value = null
      pendingOperator.value = null
      waitingForSecondOperand.value = true

      return
    }

    if (pendingOperator.value === '/') {
      if (result === 0) {
        showError()
        return
      }

      const computed = firstOperand.value / result

      expressionDisplay.value = `${formatNumber(firstOperand.value)} / ${operandText}% =`
      displayValue.value = formatNumber(computed)
      firstOperand.value = null
      pendingOperator.value = null
      waitingForSecondOperand.value = true

      return
    }

    if (pendingOperator.value === '+' || pendingOperator.value === '-') {
      result = (firstOperand.value * current) / 100
    }

    waitingForSecondOperand.value = false
    expressionDisplay.value = `${formatNumber(firstOperand.value)} ${pendingOperator.value} ${formatNumber(result)}`
  } else {
    expressionDisplay.value = `${formatNumber(current)} %`
  }

  displayValue.value = formatNumber(result)
}

function toggleSign() {
  const current = parseFloat(displayValue.value)

  if (Number.isNaN(current) || current === 0) {
    return
  }

  displayValue.value = formatNumber(current * -1)
}

function backspace() {
  if (displayValue.value === 'Error') {
    clearAll()
    return
  }

  if (waitingForSecondOperand.value) {
    return
  }

  if (displayValue.value.length <= 1) {
    displayValue.value = '0'
    return
  }

  displayValue.value = displayValue.value.slice(0, -1)
}

function clearAll() {
  displayValue.value = '0'
  firstOperand.value = null
  pendingOperator.value = null
  waitingForSecondOperand.value = false
  expressionDisplay.value = ''
}

function performCalculation(operator, first, second) {
  if (operator === '+') {
    return first + second
  }

  if (operator === '-') {
    return first - second
  }

  if (operator === '*') {
    return first * second
  }

  if (operator === '/') {
    if (second === 0) {
      return null
    }

    return first / second
  }

  return second
}

function showError() {
  displayValue.value = 'Error'
  firstOperand.value = null
  pendingOperator.value = null
  waitingForSecondOperand.value = false
  expressionDisplay.value = ''
}

function formatNumber(value) {
  const asString = String(value)

  if (asString.length <= maxLength) {
    return asString
  }

  return Number(value).toPrecision(8)
}

function sendToAmountField() {
  if (displayValue.value === 'Error') {
    return
  }

  const target = getTargetAmountField()

  if (!target) {
    expressionDisplay.value = 'Open a Transaction, Budget, or Recurring form first'
    return
  }

  target.value = displayValue.value
  target.dispatchEvent(new Event('input', { bubbles: true }))
  target.dispatchEvent(new Event('change', { bubbles: true }))
  target.focus()

  expressionDisplay.value = `Sent ${displayValue.value} to amount`
}

function getTargetAmountField() {
  const activeElement = document.activeElement

  if (isEligibleAmountInput(activeElement) && isVisible(activeElement)) {
    return activeElement
  }

  for (const id of amountFieldIds) {
    const element = document.getElementById(id)

    if (isEligibleAmountInput(element) && isVisible(element)) {
      return element
    }
  }

  return null
}

function isEligibleAmountInput(element) {
  return element instanceof HTMLInputElement && amountFieldIds.includes(element.id)
}

function isVisible(element) {
  return element instanceof HTMLElement && element.isConnected && element.getClientRects().length > 0
}
</script>

<style scoped>
.calculator-panel button,
.calculator-toggle {
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  -webkit-user-select: none;
  user-select: none;
}
</style>
