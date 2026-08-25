<script setup lang="ts">
import { Check, Info } from 'lucide-vue-next';

/**
 * One pricing answer, rendered from its blocks.
 *
 * The answers mix paragraphs, bullet lists, two comparison tables, and a
 * couple of worked calculations. One renderer over a block list beats a
 * template per question.
 */
export type Block =
    | { type: 'text'; value: string }
    | { type: 'note'; value: string }
    | { type: 'formula'; value: string }
    | { type: 'list'; items: string[] }
    | { type: 'table'; columns: string[]; rows: string[][] };

defineProps<{ blocks: Block[] }>();
</script>

<template>
    <div class="space-y-4">
        <template v-for="(block, index) in blocks" :key="index">
            <p
                v-if="block.type === 'text'"
                class="text-sm leading-7 text-[#4b6074] md:text-base"
            >
                {{ block.value }}
            </p>

            <p
                v-else-if="block.type === 'formula'"
                class="rounded-lg bg-[#f5f7f9] px-4 py-3 font-mono text-sm text-[#0b2545]"
            >
                {{ block.value }}
            </p>

            <div
                v-else-if="block.type === 'note'"
                class="flex gap-3 rounded-lg border border-[#e4d9b8] bg-[#fdf8e9] px-4 py-3"
            >
                <Info class="mt-0.5 h-4 w-4 shrink-0 text-[#a1801f]" />
                <p class="text-sm leading-6 text-[#5c4a17]">
                    {{ block.value }}
                </p>
            </div>

            <ul
                v-else-if="block.type === 'list'"
                class="grid gap-x-8 gap-y-2 sm:grid-cols-2"
            >
                <li
                    v-for="item in block.items"
                    :key="item"
                    class="flex gap-2.5"
                >
                    <span
                        class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full bg-[#7bc043]/15 text-[#7bc043]"
                    >
                        <Check class="h-2.5 w-2.5" />
                    </span>
                    <span class="text-sm leading-6 text-[#33475b]">
                        {{ item }}
                    </span>
                </li>
            </ul>

            <div
                v-else-if="block.type === 'table'"
                class="overflow-x-auto rounded-xl border border-[#eceee6]"
            >
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="bg-[#0b2545] text-white">
                            <th
                                v-for="(column, at) in block.columns"
                                :key="column"
                                :class="[
                                    'px-5 py-3 text-xs font-bold tracking-wider uppercase',
                                    at === block.columns.length - 1
                                        ? 'bg-[#7bc043]'
                                        : '',
                                ]"
                            >
                                {{ column }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#eceee6]">
                        <tr v-for="row in block.rows" :key="row[0]">
                            <td
                                v-for="(cell, at) in row"
                                :key="at"
                                :class="[
                                    'px-5 py-3',
                                    at === 0
                                        ? 'font-bold text-[#0b2545]'
                                        : 'text-[#4b6074]',
                                    at === row.length - 1
                                        ? 'bg-[#edf7e8] font-medium text-[#0b2545]'
                                        : '',
                                ]"
                            >
                                {{ cell }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
