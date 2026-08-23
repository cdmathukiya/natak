<template>
    <Head title="Team Create" />
    <Breadcrum :breadcrum="breadcrum" />
    <div class="flex lg:flex-nowrap flex-wrap gap-5">
        <div class="w-full">
            <div class="py-5 px-1 space-y-6 bg-white dark:bg-white/[0.03] border border-gray-200 rounded-2xl dark:border-gray-800">
                <div class="flex flex-wrap gap-y-3">
                    <div class="w-full px-2.5 xl:w-1/3">
                        <h4 class="mb-2 text-center text-lg font-semibold text-gray-500 xl:text-left dark:text-white/70">
                            Team Name: <span class="text-gray-800 dark:text-white/90">{{ team.name }}</span>
                        </h4>
                    </div>
                    <div class="w-full px-2.5 xl:w-1/3">
                        <h4 class="mb-2 text-center text-lg font-semibold text-gray-500 xl:text-left dark:text-white/70">
                            Kendra: <span class="text-gray-800 dark:text-white/90">{{ team.kendra }}</span>
                        </h4>
                    </div>
                    <div class="w-full px-2.5 xl:w-1/3" v-if="team?.user">
                        <h4 class="mb-2 text-center text-lg font-semibold text-gray-500 xl:text-left dark:text-white/70">
                            Name: <span class="text-gray-800 dark:text-white/90">{{ team?.user?.name }}</span>
                        </h4>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-4">
                    <!-- First table (4 columns wide) -->
                    <div class="col-span-12">
                        <h2 class="text-xl mx-2.5 font-semibold text-gray-800 dark:text-white/90 w-full my-2">Team Members</h2>
                        <table class="min-w-full border">
                            <thead>
                                <tr class="border-t border-gray-100 dark:border-white/[0.05] text-left">
                                    <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Sr No</th>
                                    <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Members Name</th>
                                    <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Members Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- {{ team }} -->
                                <tr v-for="(member, index) in team?.members" :key="member.id" class="border-t border-gray-100 dark:border-white/[0.05]">
                                    <td class="p-1 border border-gray-100 dark:border-white/[0.05] w-1/5">
                                        <p class="text-gray-700 text-theme-sm dark:text-gray-400">
                                            {{ index + 1 }}
                                        </p>
                                    </td>
                                    <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                        <p class="text-gray-700 text-theme-sm dark:text-gray-400">
                                            {{ member.name }}
                                        </p>
                                    </td>
                                    <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                        <p class="text-gray-700 text-theme-sm dark:text-gray-400">
                                            {{ member.role }}
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Layout/MainLayout.vue";
import Breadcrum from "@/Components/Breadcrum.vue";

export default {
    layout: Layout,
    props: {
        team:Object,
    },
    components: {
        Head,
        Breadcrum,
    },
    data() {
        return {
            breadcrum: {
                currentPage: 'Team',
                previousPage: 'Dashboard',
                previousPageUrl: route('dashboard')
            },
        }
    }
}

</script>
