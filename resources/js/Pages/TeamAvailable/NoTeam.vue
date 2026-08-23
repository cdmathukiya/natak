<template>
    <Head title="Team Not Assigned" />
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-xl rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center dark:border-amber-500/30 dark:bg-amber-500/10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                <i class="fa-solid fa-people-group"></i>
            </div>
            <h1 class="mt-4 text-2xl font-semibold text-gray-800 dark:text-white/90">No team assigned</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                Your account must be assigned to a team before you can add availability. Please contact the administrator.
            </p>
        </div>
    </div>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import Layout from '@/Layout/MainLayout.vue';

export default {
    layout: Layout,
    components: {
        Head,
    },
}
</script>
