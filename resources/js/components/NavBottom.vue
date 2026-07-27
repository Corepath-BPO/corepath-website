<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CalendarRange,
    Clock,
    IdCard,
    Laptop,
    LayoutGrid,
    Settings,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useWorkspace } from '@/composables/useWorkspace';
import { show as my201File } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import { dashboard, leaveCalendar, myAssets, myTime } from '@/routes';
import * as leaves from '@/routes/leaves';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.is_admin === true);
const { workspace } = useWorkspace();
const showBottomNavigation = computed(
    () => !isAdmin.value || workspace.value === 'personal',
);

const { isCurrentUrl } = useCurrentUrl();

const items = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Time', href: myTime(), icon: Clock },
    isAdmin.value
        ? { title: 'Assets', href: myAssets(), icon: Laptop }
        : { title: 'Leaves', href: leaves.index(), icon: CalendarDays },
    // Abbreviated: the bottom bar shares its width between five items.
    { title: 'PDS', href: my201File(), icon: IdCard },
    { title: 'Calendar', href: leaveCalendar(), icon: CalendarRange },
    { title: 'Settings', href: editProfile(), icon: Settings },
]);
</script>

<template>
    <nav
        v-if="showBottomNavigation"
        class="fixed inset-x-0 bottom-0 z-40 px-4 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] md:hidden"
        aria-label="Primary"
    >
        <div
            class="mx-auto flex max-w-md items-center justify-around gap-1 rounded-2xl border border-sidebar-border bg-background/95 p-1.5 shadow-lg shadow-black/10 backdrop-blur"
        >
            <Link
                v-for="item in items"
                :key="item.title"
                :href="item.href"
                :aria-current="isCurrentUrl(item.href) ? 'page' : undefined"
                class="flex flex-1 flex-col items-center gap-1 rounded-xl px-2 py-1.5 text-[10px] font-medium transition-colors"
                :class="
                    isCurrentUrl(item.href)
                        ? 'bg-primary/10 text-primary'
                        : 'text-muted-foreground hover:text-foreground'
                "
            >
                <component :is="item.icon" class="size-5" />
                <span>{{ item.title }}</span>
            </Link>
        </div>
    </nav>
</template>
