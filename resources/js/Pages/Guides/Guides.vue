<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const sections = [
    {
        title: 'С чего начать',
        guides: [
            { title: 'Выбор класса', route: 'guides.best-class' },
            { title: 'Игровой сленг', route: 'guides.words' },
            { title: 'Прокачка с 1-го по 65-й уровень', route: 'guides.leveling' },
            { title: 'Что делать после 65-го уровня', route: 'guides.endgame' },
        ],
    },
    {
        title: 'Боссы и элитные монстры',
        guides: [
            { title: 'Баффы и усиление урона', route: 'guides.buffs' },
            { title: 'Мировые боссы и их механики', route: 'guides.bosses' },
            { title: 'Точки появления элитных монстров', route: 'guides.bosses-spawn' },
        ],
    },
    {
        title: 'Классы',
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
        <template #header>
            <h1 class="text-xl font-semibold text-gray-200">Гайды по Royal Quest</h1>
        </template>

        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-12 sm:px-6 md:grid-cols-2 lg:px-8">
            <section v-for="section in sections" :key="section.title"
                     class="rounded-lg border border-gray-700 bg-gray-800 p-6">
                <h2 class="mb-4 text-lg font-semibold text-orange-400">{{ section.title }}</h2>
                <ul class="space-y-2 text-gray-200">
                    <li v-for="guide in section.guides" :key="guide.route">
                        <Link :href="route(guide.route)" class="hover:underline">{{ guide.title }}</Link>
                    </li>
                    <li v-for="video in section.videos" :key="video.url">
                        <a :href="video.url" class="hover:underline">{{ video.title }} · видео</a>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
