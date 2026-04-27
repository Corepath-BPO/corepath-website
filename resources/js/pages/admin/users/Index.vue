<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, Search, ShieldCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as adminUsers from '@/routes/admin/users';

const props = defineProps<{
    users: Array<{
        id: number;
        name: string;
        email: string;
        is_admin: boolean;
        email_verified_at: string | null;
        created_at: string;
    }>;
}>();

const search = ref('');

const filteredUsers = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.users;
    }

    return props.users.filter((user) =>
        [user.name, user.email, user.is_admin ? 'admin' : 'user']
            .filter(Boolean)
            .some((value) => value.toLowerCase().includes(term)),
    );
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Users', href: adminUsers.index() },
        ],
    },
});

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
</script>

<template>
    <Head title="Users" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div
            class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Users</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Application accounts and admin privileges.
                </p>
            </div>

            <div class="relative w-full md:max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search users..."
                    class="pl-9"
                />
            </div>
        </div>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-sidebar-border/70 bg-muted/30 text-xs font-bold tracking-wider uppercase dark:border-sidebar-border"
                    >
                        <tr>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Verified</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Joined</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border"
                    >
                        <tr
                            v-for="user in filteredUsers"
                            :key="user.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-5 py-3 font-medium">
                                {{ user.name }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ user.email }}
                            </td>
                            <td class="px-5 py-3">
                                <Check
                                    v-if="user.email_verified_at"
                                    class="h-4 w-4 text-emerald-500"
                                />
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    v-if="user.is_admin"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-bold text-primary"
                                >
                                    <ShieldCheck class="h-3 w-3" />
                                    Admin
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    User
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ formatDate(user.created_at) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="filteredUsers.length === 0"
                class="px-5 py-12 text-center text-sm text-muted-foreground"
            >
                {{
                    search
                        ? 'No users match your search.'
                        : 'No users registered yet.'
                }}
            </div>
        </div>
    </div>
</template>
