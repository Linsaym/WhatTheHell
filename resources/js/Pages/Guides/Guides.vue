<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, Backpack, ChevronRight, Compass, Shield, Swords } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const sections = [
    {
        title: 'С чего начать',
        icon: Compass,
        guides: [
            { title: 'Выбор класса', route: 'guides.best-class' },
            { title: 'Игровой сленг', route: 'guides.words' },
            { title: 'Прокачка с 1-го по 65-й уровень', route: 'guides.leveling' },
            { title: 'Что делать после 65-го уровня', route: 'guides.endgame' },
        ],
    },
    {
        title: 'Боссы и элитные монстры',
        icon: Swords,
        guides: [
            { title: 'Баффы и усиление урона', route: 'guides.buffs' },
            { title: 'Мировые боссы и их механики', route: 'guides.bosses' },
            { title: 'Точки появления элитных монстров', route: 'guides.bosses-spawn' },
        ],
    },
    {
        title: 'Классы',
        icon: Shield,
        guides: [
            { title: 'Охотник', route: 'guides.hunter' },
            { title: 'Крестоносец', route: 'guides.crusader' },
            { title: 'Волшебник', route: 'guides.wizard' },
            { title: 'Тёмный рыцарь', route: 'guides.dark-knight' },
        ],
        videos: [
            { title: 'Разбойник', url: 'https://www.youtube.com/watch?v=YTKJk-iIUaQ' },
            { title: 'Ассасин', url: 'https://www.youtube.com/watch?v=6PNu_s7HH2M' },
        ],
    },
    {
        title: 'Квесты и экипировка',
        icon: Backpack,
        guides: [
            { title: 'Полезные квесты', route: 'guides.quests' },
            { title: 'Фарм', route: 'guides.farming' },
            { title: 'Заточка предметов', route: 'guides.enchanting' },
        ],
    },
];
</script>

<template>
    <Head title="Гайды по Royal Quest" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <header class="guides-header flex items-center justify-between gap-8 rounded-3xl border border-orange-400/20 p-7 sm:px-10 sm:py-7">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-white sm:text-5xl">Гайды по Royal Quest</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300 sm:text-base">
                        Материалы из архива гильдии What the Hell.
                    </p>
                </div>
                <img src="/assets/images/Лого_2.png" alt="" width="517" height="545"
                     class="hidden w-28 shrink-0 object-contain sm:block" />
            </header>

            <div class="mt-6 grid gap-4 md:grid-cols-2">
                <section v-for="section in sections" :key="section.title"
                         class="overflow-hidden rounded-2xl border border-slate-700/80 bg-slate-800/70">
                    <h2 class="flex items-center gap-3 px-5 pb-3 pt-4 text-base font-semibold text-slate-100 sm:text-lg">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-orange-400/10 text-orange-300">
                            <component :is="section.icon" :size="19" aria-hidden="true" />
                        </span>
                        {{ section.title }}
                    </h2>
                    <ul class="divide-y divide-slate-700/70 px-3 pb-3 text-sm text-slate-200">
                        <li v-for="guide in section.guides" :key="guide.route">
                            <Link :href="route(guide.route)" class="guide-link group">
                                <span>{{ guide.title }}</span>
                                <ChevronRight :size="16" class="shrink-0 text-slate-400 group-hover:text-orange-300" aria-hidden="true" />
                            </Link>
                        </li>
                        <li v-for="video in section.videos" :key="video.url">
                            <a :href="video.url" class="guide-link group">
                                <span>{{ video.title }}</span>
                                <span class="ml-auto text-xs text-slate-400">Видео</span>
                                <ArrowUpRight :size="16" class="shrink-0 text-slate-400 group-hover:text-orange-300" aria-hidden="true" />
                            </a>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.guides-header {
    background: radial-gradient(ellipse at top right, #493041, transparent 68%), #1d2535;
}

.guide-link {
    @apply flex min-h-11 items-center justify-between gap-3 rounded-lg px-3 py-2 transition-colors hover:bg-slate-700/50 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-orange-300;
}
</style>
