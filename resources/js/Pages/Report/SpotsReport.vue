<template>
    <Head title="Spots Report" />
    <Breadcrum :breadcrum="breadcrum" />
    <div class="flex lg:flex-nowrap flex-wrap gap-5">
        <div class="w-full">
            <div class="py-5 px-1 space-y-6 bg-white dark:bg-white/[0.03] border border-gray-200 rounded-2xl dark:border-gray-800">
                <form @submit.prevent="search()" enctype="multipart/form-data">
                    <div class="flex flex-wrap gap-y-3">
                        <div class="w-full px-2.5 xl:w-1/4">
                            <label for="from_date" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                From Date<span class="text-error-500">*</span>
                            </label>
                            <input type="date" id="from_date" v-model="form.from_date" onclick="this.showPicker()" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                            <p v-if="form.errors?.from_date" class="text-theme-xs text-error-500 mt-1.5">
                                {{ form.errors.from_date }}
                            </p>
                        </div>
                        <div class="w-full px-2.5 xl:w-1/4">
                            <label for="to_date" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                To Date<span class="text-error-500">*</span>
                            </label>
                            <input type="date" id="to_date" v-model="form.to_date" onclick="this.showPicker()" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                            <p v-if="form.errors?.to_date" class="text-theme-xs text-error-500 mt-1.5">
                                {{ form.errors.to_date }}
                            </p>
                        </div>
                       <div class="w-full px-2.5 xl:w-1/4">
                            <label for="team_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Select Team<span class="text-error-500">*</span>
                            </label>
                            <div class="relative z-20 bg-transparent">
                                <select v-model="form.team_id" id="team_id" @change="getTeamDetails" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                    <option value="">Select</option>
                                    <option v-for="(value, key) in teams" :value="key">{{ value }}</option>
                                </select>
                                <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </span>
                            </div>
                            <p v-if="form.errors?.team_id" class="text-theme-xs text-error-500 mt-1.5">
                                {{ form.errors.team_id }}
                            </p>
                        </div>
                        <div class="w-full px-2.5 xl:w-1/7">
                            <label>&nbsp;</label>
                            <button type="submit" class="flex items-center justify-center w-full gap-2 p-3 text-sm font-medium text-white transition-colors rounded-lg bg-brand-500 hover:bg-brand-600">
                                Search
                                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M4.98481 2.44399C3.11333 1.57147 1.15325 3.46979 1.96543 5.36824L3.82086 9.70527C3.90146 9.89367 3.90146 10.1069 3.82086 10.2953L1.96543 14.6323C1.15326 16.5307 3.11332 18.4291 4.98481 17.5565L16.8184 12.0395C18.5508 11.2319 18.5508 8.76865 16.8184 7.961L4.98481 2.44399ZM3.34453 4.77824C3.0738 4.14543 3.72716 3.51266 4.35099 3.80349L16.1846 9.32051C16.762 9.58973 16.762 10.4108 16.1846 10.68L4.35098 16.197C3.72716 16.4879 3.0738 15.8551 3.34453 15.2223L5.19996 10.8853C5.21944 10.8397 5.23735 10.7937 5.2537 10.7473L9.11784 10.7473C9.53206 10.7473 9.86784 10.4115 9.86784 9.99726C9.86784 9.58304 9.53206 9.24726 9.11784 9.24726L5.25157 9.24726C5.2358 9.20287 5.2186 9.15885 5.19996 9.11528L3.34453 4.77824Z" fill=""></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </form>
                <div class="h-px mx-2.5 w-full bg-gray-200 dark:bg-gray-800"></div>
                <div class="flex flex-col h-[22px] justify-between gap-5 px-5 sm:flex-row lg:items-center dark:border-gray-800">
                    <h2 class="text-3xl mx-2.5 font-semibold text-gray-800 dark:text-white/90 w-full">Spots</h2>
                    <button @click="exportToExcel('spots-report', 'spots-report.xlsx')" class="hover:text-dark-900 shadow-theme-xs relative flex h-11 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-3 whitespace-nowrap text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M16.6661 13.3333V15.4166C16.6661 16.1069 16.1064 16.6666 15.4161 16.6666H4.58203C3.89168 16.6666 3.33203 16.1069 3.33203 15.4166V13.3333M10.0004 3.33325L10.0004 13.3333M6.14456 7.18708L9.9986 3.33549L13.8529 7.18708" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                        Export CSV
                    </button>
                </div>
                <table class="min-w-full" :id="`spots-report`">
                    <thead>
                        <tr class="border-t border-gray-100 dark:border-white/[0.05] text-left">
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Sr No</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Data</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Spots Name</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300">Team Name</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300 text-end">Children</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300 text-end">Women</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300 text-end">Men</th>
                            <th class="p-1 border border-gray-100 dark:border-white/[0.05] dark:text-gray-300 text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(spot, index) in sopts" class="border-t border-gray-100 dark:border-white/[0.05]">
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white">
                                    {{ index + 1 }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white">
                                    {{  formatDate(spot?.team_availables?.date) }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white">
                                    {{ spot.spots_name }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white">
                                    {{  teams[spot?.team_availables.team_id] }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white text-end">
                                    {{ spot.children }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white text-end">
                                    {{ spot.women }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05]">
                                <p class="text-gray-700 dark:text-white text-end">
                                    {{ spot.men }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05] font-semibold text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    {{ rowTotal(spot) }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-gray-100 dark:border-white/[0.05] font-semibold">
                            <td colspan="4" class="p-1 border border-gray-100 dark:border-white/[0.05] text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    Total
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05] text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    {{ allTotals.children }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05] text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    {{ allTotals.women }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05] text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    {{ allTotals.men }}
                                </p>
                            </td>
                            <td class="p-1 border border-gray-100 dark:border-white/[0.05] text-end">
                                <p class="text-gray-800 text-theme-sm dark:text-white">
                                    {{ allTotals.grand }}
                                </p>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</template>

<script>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Layout/MainLayout.vue";
import Breadcrum from "@/Components/Breadcrum.vue";
import axios from "axios";
import common from "../../Components/Composables/Common";

export default {
    layout: Layout,
    components: {
        Head,
        Breadcrum,
    },
    props: {
        sopts:Object,
        teams: Object,
        date: Object,
    },
    created() {
        const { exportToExcel, getSerialNumber } = common();
        this.exportToExcel = exportToExcel;
        this.getSerialNumber = getSerialNumber;
    },
    data() {
        return {
            breadcrum: {
                currentPage: 'Spots Report',
                previousPage: 'Dashboard',
                previousPageUrl: route('dashboard')
            },
            form: {
                from_date: this.date.from_date || '',
                to_date: this.date.to_date || '',
                team_id: this.date.team_id || '',
            },
        }
    },
    computed: {
        allTotals() {
            const totals = { children: 0, women: 0, men: 0, grand: 0 };
            if (!Array.isArray(this.sopts)) return totals;
                this.sopts.forEach(spot => {
                totals.children += Number(spot.children) || 0;
                totals.women += Number(spot.women) || 0;
                totals.men += Number(spot.men) || 0;
                totals.grand += this.rowTotal(spot);
            });
            console.log(totals);
            return totals;
        }
    },
    methods: {
        search() {
            let url = route('spotsReport');
            this.form.errors = {},
            this.$inertia.get(url, this.form, {
                preserveState: true,
            });
        },
        formatDate(dateStr) {
            if (!dateStr) return '';
            const [year, month, day] = dateStr.split('-');
            return `${day}/${month}/${year}`;
        },
        rowTotal(spot) {
            return Number(spot.women) + Number(spot.men) + Number(spot.children);
        },

        async getTeamDetails() {
            let url = route('get_team_details');

            if (this.form.team_id) {
                let res = await axios.get(url, {
                    params: {
                        team_id: this.form.team_id,
                    }
                });
                this.team = res.data || [];
            } else {
                this.team = [];
            }
        },
    }
}
</script>
