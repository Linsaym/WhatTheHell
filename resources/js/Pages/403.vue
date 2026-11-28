<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
</script>

<template>
    <Head title="Нет доступа" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-200">Нет доступа</h1>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-gray-700 bg-gray-800 p-6">
                <p class="text-gray-200">Таймер доступен участникам с уровнем прав «medium» и выше.</p>
                <Link :href="route('guides')" class="mt-4 inline-block text-orange-400 hover:underline">
                    Перейти к гайдам
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
