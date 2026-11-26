<template>
  <DashboardLayout :page-title="t.pageTitle">
    <div class="space-y-6 survey-report" :dir="isAr ? 'rtl' : 'ltr'">
      <!-- Toolbar -->
      <div class="flex flex-wrap items-end justify-between gap-3 print:hidden">
        <Link :href="$route('dashboard.surveys.index')" class="text-sm text-green-800 font-semibold hover:underline">
          {{ t.back }}
        </Link>
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="applyFilters">
          <div>
            <label class="block text-xs text-gray-500 mb-1">{{ t.from }}</label>
            <input v-model="from" type="date" class="border border-gray-300 rounded-md px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs text-gray-500 mb-1">{{ t.to }}</label>
            <input v-model="to" type="date" class="border border-gray-300 rounded-md px-3 py-2 text-sm" />
          </div>
          <button type="submit" class="px-4 py-2 bg-green-800 text-white rounded-md text-sm font-semibold hover:bg-green-900">
            {{ t.apply }}
          </button>
          <button
            v-if="from || to"
            type="button"
            class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50"
            @click="resetFilters"
          >
            {{ t.reset }}
          </button>
          <button
            type="button"
            class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50"
            @click="printReport"
          >
            {{ t.print }}
          </button>
        </form>
      </div>

      <div v-if="summary.responses === 0" class="bg-white rounded-lg shadow px-6 py-16 text-center text-gray-500">
        {{ t.noData }}
      </div>

      <template v-else>
        <!-- Hero: overall satisfaction -->
        <section class="bg-white rounded-xl shadow p-6 grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
          <div class="flex flex-col items-center">
            <div class="relative w-52 h-52">
              <canvas ref="gaugeCanvas"></canvas>
              <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <span class="text-4xl font-extrabold" :style="{ color: level.color }">{{ fmt(summary.overall_satisfaction) }}%</span>
                <span class="text-xs text-gray-500 mt-1">{{ t.overall }}</span>
              </div>
            </div>
            <span class="mt-3 px-4 py-1 rounded-full text-sm font-bold text-white" :style="{ backgroundColor: level.color }">
              {{ level.label }}
            </span>
          </div>

          <div class="lg:col-span-2 grid grid-cols-2 md:grid-cols-3 gap-4">
            <div v-for="card in cards" :key="card.label" class="rounded-lg border border-gray-100 bg-gray-50 p-4">
              <p class="text-xs text-gray-500">{{ card.label }}</p>
              <p class="text-2xl font-bold mt-1" :class="card.class || 'text-gray-900'">{{ card.value }}</p>
              <p v-if="card.hint" class="text-xs text-gray-400 mt-1">{{ card.hint }}</p>
            </div>
          </div>
        </section>

        <!-- Per question -->
        <section>
          <h2 class="text-lg font-bold text-gray-900 mb-3">{{ t.perQuestion }}</h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div v-for="q in questionRows" :key="q.key" class="bg-white rounded-lg shadow p-5">
              <div class="flex items-start justify-between gap-2">
                <h3 class="font-semibold text-gray-800">{{ q.label }}</h3>
                <span class="text-xs font-bold px-2 py-1 rounded-full text-white" :style="{ backgroundColor: q.level.color }">{{ q.level.label }}</span>
              </div>
              <div class="mt-3 flex items-end gap-2">
                <span class="text-3xl font-extrabold text-gray-900">{{ fmt(q.satisfaction) }}%</span>
                <span class="text-sm text-gray-500 mb-1">({{ fmt(q.average) }} / 5)</span>
              </div>
              <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden mt-2">
                <div class="h-full rounded-full transition-all" :style="{ width: (q.satisfaction || 0) + '%', backgroundColor: q.level.color }"></div>
              </div>
              <p class="text-xs text-gray-500 mt-2">
                {{ t.satisfiedRate }}: <span class="font-semibold text-gray-800">{{ fmt(q.satisfied_rate) }}%</span>
              </p>

              <div class="mt-4 space-y-1.5">
                <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-2 text-xs">
                  <span class="w-6 text-gray-500 text-center">{{ star }}★</span>
                  <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full" :style="{ width: starPercent(q, star) + '%', backgroundColor: starColors[star] }"></div>
                  </div>
                  <span class="w-14 text-end text-gray-600">{{ q.distribution[star] }} ({{ starPercent(q, star) }}%)</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Charts row -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="bg-white rounded-lg shadow p-5 lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-3">{{ t.chartQuestions }}</h3>
            <div class="h-72"><canvas ref="barCanvas"></canvas></div>
          </div>
          <div class="bg-white rounded-lg shadow p-5">
            <h3 class="font-semibold text-gray-800 mb-3">{{ t.chartDistribution }}</h3>
            <div class="h-72"><canvas ref="pieCanvas"></canvas></div>
          </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="bg-white rounded-lg shadow p-5 lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-3">{{ t.chartTrend }}</h3>
            <div class="h-72"><canvas ref="lineCanvas"></canvas></div>
          </div>
          <div class="bg-white rounded-lg shadow p-5">
            <h3 class="font-semibold text-gray-800 mb-3">{{ t.chartComplaints }}</h3>
            <div class="h-72"><canvas ref="complaintCanvas"></canvas></div>
          </div>
        </section>

        <!-- Complaints -->
        <section v-if="recent_complaints.length" class="bg-white rounded-lg shadow p-5">
          <h3 class="font-semibold text-gray-800 mb-3">{{ t.recentComplaints }}</h3>
          <ul class="divide-y divide-gray-100">
            <li v-for="c in recent_complaints" :key="c.id" class="py-3 flex items-start justify-between gap-4">
              <div>
                <p class="font-semibold text-gray-900 text-sm">{{ c.customer_name }}</p>
                <p class="text-sm text-gray-600 mt-0.5">{{ c.details }}</p>
              </div>
              <div class="text-end shrink-0">
                <p class="text-xs text-gray-400">{{ c.date }}</p>
                <Link :href="$route('dashboard.surveys.show', c.id)" class="text-xs text-green-800 font-semibold hover:underline print:hidden">
                  {{ t.details }}
                </Link>
              </div>
            </li>
          </ul>
        </section>
      </template>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Chart from 'chart.js/auto'
import DashboardLayout from '@/Layouts/DashboardLayout.vue'

const props = defineProps({
  filters: { type: Object, required: true },
  summary: { type: Object, required: true },
  questions: { type: Array, required: true },
  overall_distribution: { type: Object, required: true },
  trend: { type: Array, required: true },
  recent_complaints: { type: Array, required: true },
})

const page = usePage()
const isAr = computed(() => page.props.locale === 'ar')
const from = ref(props.filters.from || '')
const to = ref(props.filters.to || '')

const gaugeCanvas = ref(null)
const barCanvas = ref(null)
const pieCanvas = ref(null)
const lineCanvas = ref(null)
const complaintCanvas = ref(null)
let charts = []

const starColors = { 1: '#dc2626', 2: '#f97316', 3: '#eab308', 4: '#84cc16', 5: '#15803d' }

const t = computed(() => {
  if (!isAr.value) {
    return {
      pageTitle: 'General Survey Report',
      back: '← Back to surveys',
      from: 'From',
      to: 'To',
      apply: 'Apply',
      reset: 'Reset',
      print: 'Print',
      noData: 'No survey responses for this period yet.',
      overall: 'Overall satisfaction',
      perQuestion: 'Satisfaction per question',
      satisfiedRate: 'Satisfied customers (4–5 stars)',
      chartQuestions: 'Satisfaction by question (%)',
      chartDistribution: 'All ratings distribution',
      chartTrend: 'Satisfaction trend by month',
      chartComplaints: 'Complaints',
      recentComplaints: 'Latest complaints',
      details: 'Details',
      sent: 'Surveys sent',
      responses: 'Responses',
      responseRate: 'Response rate',
      average: 'Overall average',
      satisfied: 'Satisfied answers',
      complaints: 'Complaints',
      complaintRate: 'of responses',
      withComplaint: 'With complaint',
      withoutComplaint: 'No complaint',
      stars: 'stars',
      languages: 'Arabic / English',
      service: 'Service quality',
      delivery: 'Delivery time',
      report: 'Report quality',
      overallLine: 'Overall',
      levels: ['Excellent', 'Very good', 'Good', 'Fair', 'Poor'],
    }
  }
  return {
    pageTitle: 'التقرير العام للاستبيانات',
    back: '← العودة إلى الاستبيانات',
    from: 'من تاريخ',
    to: 'إلى تاريخ',
    apply: 'تطبيق',
    reset: 'إعادة تعيين',
    print: 'طباعة',
    noData: 'لا توجد ردود على الاستبيانات في هذه الفترة بعد.',
    overall: 'نسبة الرضا العام',
    perQuestion: 'نسبة الرضا لكل سؤال',
    satisfiedRate: 'العملاء الراضون (4–5 نجوم)',
    chartQuestions: 'نسبة الرضا حسب السؤال (%)',
    chartDistribution: 'توزيع جميع التقييمات',
    chartTrend: 'اتجاه الرضا شهريًا',
    chartComplaints: 'الشكاوى',
    recentComplaints: 'آخر الشكاوى',
    details: 'التفاصيل',
    sent: 'استبيانات مرسلة',
    responses: 'عدد الردود',
    responseRate: 'نسبة الرد',
    average: 'المتوسط العام',
    satisfied: 'إجابات راضية',
    complaints: 'الشكاوى',
    complaintRate: 'من الردود',
    withComplaint: 'يوجد شكوى',
    withoutComplaint: 'لا توجد شكوى',
    stars: 'نجوم',
    languages: 'عربي / إنجليزي',
    service: 'جودة الخدمة',
    delivery: 'وقت التسليم',
    report: 'جودة التقرير',
    overallLine: 'العام',
    levels: ['ممتاز', 'جيد جدًا', 'جيد', 'مقبول', 'ضعيف'],
  }
})

function levelFor(pct) {
  const l = t.value.levels
  if (pct == null) return { label: '—', color: '#9ca3af' }
  if (pct >= 90) return { label: l[0], color: '#15803d' }
  if (pct >= 80) return { label: l[1], color: '#65a30d' }
  if (pct >= 70) return { label: l[2], color: '#ca8a04' }
  if (pct >= 50) return { label: l[3], color: '#ea580c' }
  return { label: l[4], color: '#dc2626' }
}

const level = computed(() => levelFor(props.summary.overall_satisfaction))

const labelOf = (key) => ({
  service_quality: t.value.service,
  delivery_time: t.value.delivery,
  report_quality: t.value.report,
}[key])

const questionRows = computed(() =>
  props.questions.map((q) => ({ ...q, label: labelOf(q.key), level: levelFor(q.satisfaction) })),
)

const cards = computed(() => [
  { label: t.value.responses, value: props.summary.responses, hint: `${t.value.sent}: ${props.summary.sent}` },
  { label: t.value.responseRate, value: `${fmt(props.summary.response_rate)}%` },
  { label: t.value.average, value: `${fmt(props.summary.overall_average)} / 5` },
  { label: t.value.satisfied, value: `${fmt(props.summary.satisfied_rate)}%`, class: 'text-emerald-700' },
  {
    label: t.value.complaints,
    value: props.summary.complaints,
    hint: `${fmt(props.summary.complaint_rate)}% ${t.value.complaintRate}`,
    class: props.summary.complaints > 0 ? 'text-red-700' : 'text-gray-900',
  },
  { label: t.value.languages, value: `${props.summary.languages.ar} / ${props.summary.languages.en}` },
])

function fmt(v) {
  if (v === null || v === undefined) return '—'
  return Number(v).toLocaleString(isAr.value ? 'en-US' : 'en-US', { maximumFractionDigits: 1 })
}

function starPercent(q, star) {
  const total = Object.values(q.distribution).reduce((a, b) => a + b, 0)
  return total > 0 ? Math.round((q.distribution[star] / total) * 100) : 0
}

function monthLabel(m) {
  const d = new Date(`${m}-01T00:00:00`)
  return d.toLocaleDateString(isAr.value ? 'ar-SA-u-nu-latn' : 'en-GB', { month: 'short', year: 'numeric' })
}

function destroyCharts() {
  charts.forEach((c) => c.destroy())
  charts = []
}

function buildCharts() {
  destroyCharts()
  if (props.summary.responses === 0) return

  const fontFamily = isAr.value ? 'Tajawal, Cairo, sans-serif' : undefined
  Chart.defaults.font.family = fontFamily || Chart.defaults.font.family
  const legendOpts = { rtl: isAr.value, labels: { usePointStyle: true, boxWidth: 8 } }

  // Gauge (half-ring style donut)
  if (gaugeCanvas.value) {
    const pct = props.summary.overall_satisfaction || 0
    charts.push(new Chart(gaugeCanvas.value, {
      type: 'doughnut',
      data: {
        datasets: [{
          data: [pct, 100 - pct],
          backgroundColor: [level.value.color, '#e5e7eb'],
          borderWidth: 0,
        }],
      },
      options: {
        cutout: '78%',
        plugins: { legend: { display: false }, tooltip: { enabled: false } },
      },
    }))
  }

  // Bar: satisfaction per question
  if (barCanvas.value) {
    charts.push(new Chart(barCanvas.value, {
      type: 'bar',
      data: {
        labels: questionRows.value.map((q) => q.label),
        datasets: [
          {
            label: t.value.overall,
            data: questionRows.value.map((q) => q.satisfaction),
            backgroundColor: questionRows.value.map((q) => q.level.color),
            borderRadius: 8,
            maxBarThickness: 64,
          },
          {
            label: t.value.satisfiedRate,
            data: questionRows.value.map((q) => q.satisfied_rate),
            backgroundColor: '#bbf7d0',
            borderRadius: 8,
            maxBarThickness: 64,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        scales: {
          y: { min: 0, max: 100, ticks: { callback: (v) => `${v}%` }, position: isAr.value ? 'right' : 'left' },
          x: { reverse: isAr.value, grid: { display: false } },
        },
        plugins: {
          legend: { ...legendOpts, position: 'bottom' },
          tooltip: { rtl: isAr.value, callbacks: { label: (c) => `${c.dataset.label}: ${c.parsed.y}%` } },
        },
      },
    }))
  }

  // Pie: ratings distribution
  if (pieCanvas.value) {
    const stars = [5, 4, 3, 2, 1]
    charts.push(new Chart(pieCanvas.value, {
      type: 'doughnut',
      data: {
        labels: stars.map((s) => `${s} ${t.value.stars}`),
        datasets: [{
          data: stars.map((s) => props.overall_distribution[s] || 0),
          backgroundColor: stars.map((s) => starColors[s]),
          borderColor: '#fff',
          borderWidth: 2,
        }],
      },
      options: {
        maintainAspectRatio: false,
        cutout: '55%',
        plugins: {
          legend: { ...legendOpts, position: 'bottom' },
          tooltip: {
            rtl: isAr.value,
            callbacks: {
              label: (c) => {
                const total = c.dataset.data.reduce((a, b) => a + b, 0)
                const pct = total > 0 ? Math.round((c.parsed / total) * 100) : 0
                return `${c.label}: ${c.parsed} (${pct}%)`
              },
            },
          },
        },
      },
    }))
  }

  // Line: monthly trend
  if (lineCanvas.value) {
    const palette = { overall: '#15803d', service: '#2563eb', delivery: '#f59e0b', report: '#9333ea' }
    const mk = (label, key, color, dashed = false, width = 2) => ({
      label,
      data: props.trend.map((p) => p[key]),
      borderColor: color,
      backgroundColor: color + '22',
      borderWidth: width,
      borderDash: dashed ? [5, 4] : [],
      tension: 0.35,
      pointRadius: 4,
      fill: key === 'satisfaction',
    })
    charts.push(new Chart(lineCanvas.value, {
      type: 'line',
      data: {
        labels: props.trend.map((p) => monthLabel(p.month)),
        datasets: [
          mk(t.value.overallLine, 'satisfaction', palette.overall, false, 3),
          mk(t.value.service, 'service_quality', palette.service, true),
          mk(t.value.delivery, 'delivery_time', palette.delivery, true),
          mk(t.value.report, 'report_quality', palette.report, true),
        ],
      },
      options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: { min: 0, max: 100, ticks: { callback: (v) => `${v}%` }, position: isAr.value ? 'right' : 'left' },
          x: { reverse: isAr.value, grid: { display: false } },
        },
        plugins: {
          legend: { ...legendOpts, position: 'bottom' },
          tooltip: { rtl: isAr.value, callbacks: { label: (c) => `${c.dataset.label}: ${c.parsed.y}%` } },
        },
      },
    }))
  }

  // Doughnut: complaints
  if (complaintCanvas.value) {
    const withC = props.summary.complaints
    const without = props.summary.responses - withC
    charts.push(new Chart(complaintCanvas.value, {
      type: 'doughnut',
      data: {
        labels: [t.value.withoutComplaint, t.value.withComplaint],
        datasets: [{
          data: [without, withC],
          backgroundColor: ['#15803d', '#dc2626'],
          borderColor: '#fff',
          borderWidth: 2,
        }],
      },
      options: {
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
          legend: { ...legendOpts, position: 'bottom' },
          tooltip: {
            rtl: isAr.value,
            callbacks: {
              label: (c) => {
                const total = c.dataset.data.reduce((a, b) => a + b, 0)
                const pct = total > 0 ? Math.round((c.parsed / total) * 100) : 0
                return `${c.label}: ${c.parsed} (${pct}%)`
              },
            },
          },
        },
      },
    }))
  }
}

function applyFilters() {
  router.get(route('dashboard.surveys.report'), {
    from: from.value || undefined,
    to: to.value || undefined,
  }, { preserveState: true, replace: true })
}

function resetFilters() {
  from.value = ''
  to.value = ''
  applyFilters()
}

function printReport() {
  window.print()
}

onMounted(() => nextTick(buildCharts))
watch(
  () => [props.summary, props.questions, props.trend, props.overall_distribution, isAr.value],
  () => nextTick(buildCharts),
  { deep: true },
)
onBeforeUnmount(destroyCharts)
</script>
