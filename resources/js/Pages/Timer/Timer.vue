<script setup>
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import moment from 'moment';
import { onMounted, onUnmounted, ref } from 'vue';
import { useToast } from 'vue-toastification';
import 'vue-toastification/dist/index.css';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MyTooltip from '@/Components/func/MyTooltip.vue';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import { calculateBossTimers } from './bossTimers.js';

const props = defineProps({
    bosses: { type: Array, required: true },
    hiddenBosses: { type: Array, required: true },
});

const toast = useToast();
const formatTime = (time) => moment(time).format('DD.MM.YYYY HH:mm:ss');
const currentDateTime = () => moment().format('YYYY-MM-DDTHH:mm:ss');

const bossList = ref(props.bosses);
const hiddenBossList = ref(props.hiddenBosses);
const time = ref(currentDateTime());
const comment = ref('');
const voiceMode = ref('girl');
const isHistoryModalOpen = ref(false);
const bossHistory = ref([]);
const bossBeingEdited = ref(null);
const isEditModalOpen = ref(false);
const isSaving = ref(false);
const lastPlayed = new Map();
const soundOffsets = new Map([[300, 300], [60, 60], [1, 0]]);
let interval;

async function playRespawnSound(boss) {
    const offset = soundOffsets.get(boss.secondsLeft);
    if (voiceMode.value === 'off' || offset === undefined) return;

    const key = `${boss.id}:${offset}`;
    if (lastPlayed.get(key) === boss.respawnAt) return;
    lastPlayed.set(key, boss.respawnAt);

    const url = `/assets/sounds/${encodeURIComponent(boss.name)}${offset}.ogg`;
    try {
        const response = await fetch(url, { method: 'HEAD' });
        if (response.ok) await new Audio(url).play();
    } catch (error) {
        console.warn('Не удалось воспроизвести уведомление', error);
    }
}

function updateRespawnTimers() {
    bossList.value = calculateBossTimers(bossList.value);
    bossList.value.forEach(playRespawnSound);
}

function getBackground(boss) {
    if (boss.status === 'Respawn') return 'respawn-bg';
    if (boss.status === 'lost') return 'lost-bg';
    return boss.cd === 0 ? 'simple-bg' : 'almost-lost-bg';
}

onMounted(() => {
    updateRespawnTimers();
    interval = setInterval(updateRespawnTimers, 1000);
});
onUnmounted(() => clearInterval(interval));

function editDeathTime(boss) {
    bossBeingEdited.value = boss;
    time.value = currentDateTime();
    comment.value = '';
    isEditModalOpen.value = true;
}

async function updateBossLists(sendRequest, successMessage, errorMessage) {
    try {
        const { data } = await sendRequest();
        bossList.value = data.bosses;
        hiddenBossList.value = data.hiddenBosses;
        updateRespawnTimers();
        toast.success(successMessage);
        return true;
    } catch (error) {
        console.error(errorMessage, error);
        toast.error(errorMessage);
        return false;
    }
}

async function setNewDeathTime() {
    const enteredTime = moment(time.value);
    if (!enteredTime.isValid() || enteredTime.isAfter(moment())) {
        toast.error('Укажите корректное время в прошлом');
        return;
    }

    isSaving.value = true;
    const saved = await updateBossLists(
        () => axios.put(route('api.set-currently-time-death', bossBeingEdited.value.id), {
            time_of_death: enteredTime.toISOString(),
            comment: comment.value,
        }),
        'Время обновлено',
        'Не удалось изменить время',
    );
    isSaving.value = false;
    if (saved) isEditModalOpen.value = false;
}

async function dropTime(id) {
    await updateBossLists(
        () => axios.put(route('api.set-currently-time-death', id), {
            time_of_death: moment().subtract(3, 'days').toISOString(),
            comment: 'Респ утерян',
        }),
        'Респ помечен как потерянный',
        'Не удалось сбросить таймер',
    );
}

async function setDieNow(id) {
    await updateBossLists(
        () => axios.put(route('api.boss-die', id)),
        'Время обновлено',
        'Не удалось отметить убийство',
    );
}

async function addBossInHiddenList(id) {
    await updateBossLists(
        () => axios.post(route('api.hide-boss', id)),
        'Босс скрыт',
        'Не удалось скрыть босса',
    );
}

async function deleteBossFromHiddenList(id) {
    await updateBossLists(
        () => axios.delete(route('api.delete-boss-from-hide-list', id)),
        'Босс снова отображается',
        'Не удалось вернуть босса в список',
    );
}

async function getBossHistory(id) {
    try {
        const { data } = await axios.get(route('api.boss-history', id));
        bossHistory.value = data;
        isHistoryModalOpen.value = true;
    } catch (error) {
        console.error('Не удалось получить историю', error);
        toast.error('Не удалось получить историю');
    }
}

const hasCustomComment = (boss) => Boolean(boss.comment && boss.comment !== 'По кнопке "Умер!"');
</script>

<template>
    <Head title="Timer">
        <!--Без адаптива пока что-->
        <meta name="viewport" content="width=1200">
    </Head>
    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200"
            >
                Таймер боссов
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800"
                >
                    <div class="p-6 text-gray-100">
                        <Tabs default-value="showed">
                            <div class="flex justify-between">
                                <TabsList class="grid grid-cols-2 w-[400px] mb-6 p-2 rounded">
                                    <TabsTrigger class="data-[state=active]:bg-stone-700 rounded-lg" value="showed">
                                        All
                                    </TabsTrigger>
                                    <TabsTrigger class="data-[state=active]:bg-stone-700 rounded-lg" value="hidden">
                                        Hidden
                                    </TabsTrigger>
                                </TabsList>
                                <div class="p-4">
                                    <Select v-model="voiceMode">
                                        <SelectTrigger
                                            class="w-[150px] h-10 border border-slate-700 bg-[#111827] text-white transition-colors duration-200 hover:bg-[#161e2e] hover:border-slate-600 focus:ring-0 focus:ring-offset-0">
                                            <div class="flex items-center gap-2"><span>🔊</span>
                                                <SelectValue><span v-if="voiceMode === 'off'">Без озвучки</span><span
                                                    v-else-if="voiceMode === 'girl'">Девочка ✨</span></SelectValue>
                                            </div>
                                        </SelectTrigger>
                                        <SelectContent
                                            class="border border-slate-700 bg-[#111827] text-white shadow-none">
                                            <SelectItem value="off"
                                                        class="cursor-pointer focus:bg-slate-800 focus:text-white">🔇 Без
                                                озвучки
                                            </SelectItem>
                                            <SelectItem value="girl"
                                                        class="cursor-pointer focus:bg-slate-800 focus:text-white">🔊
                                                Девочка ✨
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <TabsContent value="showed">
                                <div v-for="boss in bossList" :key="boss.id"
                                     class="px-3  rounded mb-2 flex align-middle gap-4 text-xl items-center"
                                     :class="getBackground(boss)">
                                    <div>
                                        <MyTooltip>
                                            <template v-slot:main>
                                                <img class="w-16 h-16 object-cover"
                                                     :src="`/assets/images/bosses/Портрет_${boss.name.replaceAll(' ','_')}.png`"
                                                     :alt="boss.name">
                                            </template>
                                            <template v-slot:text>
                                                <ul>
                                                    <li>Respawn - {{ boss.respawn }}</li>
                                                    <li>Время смерти босса - {{ formatTime(boss.time_to_death) }}</li>
                                                </ul>
                                            </template>
                                        </MyTooltip>
                                    </div>
                                    <div class="w-80">{{ boss.name }}</div>
                                    <div class="w-52">
                                        <MyTooltip>
                                            <template v-slot:main>
                                                <div style="position: relative">
                                                    {{ boss.respawnTime }}
                                                    <p v-if="boss.status !== 'lost'"
                                                       style="position: absolute; right: -41px;top: -12px; font-size: 15px; display: block;width: 40px; text-align: left">
                                                        <span v-if="hasCustomComment(boss)">💬</span>
                                                        <span v-if="boss.cd" class="text-gray-400">{{ boss.cd }}</span>
                                                    </p>

                                                </div>

                                            </template>
                                            <template v-slot:text>
                                                <p>
                                                    Время возрождения босса<br>
                                                    <span v-if="boss.comment">💬 - {{ boss.comment }}<br></span>
                                                    <span v-if="boss.cd">
                                                        <span class="text-gray-400">{{ boss.cd }}</span> - сколько раз босс по кд
                                                    </span>
                                                </p>
                                            </template>
                                        </MyTooltip>
                                    </div>
                                    <div>
                                        <MyTooltip>
                                            <template v-slot:main>
                                                {{ boss.timeLeft === 'Lost' ? '' : boss.timeLeft }}
                                            </template>
                                            <template v-slot:text>
                                                Время до возрождения
                                            </template>
                                        </MyTooltip>
                                    </div>
                                    <div class="flex gap-4 ml-auto my-auto align-middle">
                                        <Button variant="secondary" @click="setDieNow(boss.id)">Умер!</Button>
                                        <Button variant="secondary" @click="editDeathTime(boss)">
                                            Указать точное время
                                        </Button>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger as-child>
                                                <Button variant="secondary">⋮</Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent class="w-56">
                                                <DropdownMenuItem @select="getBossHistory(boss.id)">
                                                    История изменений
                                                </DropdownMenuItem>
                                                <DropdownMenuItem @select="dropTime(boss.id)">
                                                    Респ утерян
                                                </DropdownMenuItem>
                                                <DropdownMenuItem @select="addBossInHiddenList(boss.id)">
                                                    Скрыть
                                                </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </div>
                                </div>
                            </TabsContent>
                            <TabsContent value="hidden">
                                <div v-for="boss in hiddenBossList" :key="boss.id"
                                     class="px-3  rounded mb-2 flex align-middle gap-4 text-xl items-center">
                                    <div>
                                        <img class="w-16 h-16 object-cover"
                                             :src="`/assets/images/bosses/Портрет_${boss.name.replaceAll(' ','_')}.png`"
                                             :alt="boss.name">
                                    </div>
                                    <div class="w-80">{{ boss.name }}</div>
                                    <div class="flex gap-4 ml-auto my-auto align-middle">
                                        <Button variant="secondary" @click="deleteBossFromHiddenList(boss.id)">
                                            Добавить
                                        </Button>
                                    </div>
                                </div>
                            </TabsContent>
                        </Tabs>
                        <Dialog v-model:open="isEditModalOpen">
                            <DialogContent class="sm:max-w-[525px]">
                                <DialogHeader>
                                    <DialogTitle>Указать время смерти</DialogTitle>
                                    <DialogDescription>{{ bossBeingEdited?.name }}</DialogDescription>
                                </DialogHeader>
                                <form class="grid gap-4" @submit.prevent="setNewDeathTime">
                                    <div class="grid gap-2">
                                        <Label for="time-to-death">Время смерти</Label>
                                        <Input id="time-to-death" v-model="time" type="datetime-local" step="1" required />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="death-comment">Комментарий</Label>
                                        <Input id="death-comment" v-model="comment" maxlength="40" />
                                    </div>
                                    <DialogFooter>
                                        <Button type="submit" :disabled="isSaving">Сохранить</Button>
                                    </DialogFooter>
                                </form>
                            </DialogContent>
                        </Dialog>
                        <Dialog v-model:open="isHistoryModalOpen">
                            <DialogContent
                                class="sm:max-w-[700px] bg-gradient-to-br from-gray-900 to-gray-800 border border-gray-700 shadow-2xl p-4">
                                <DialogHeader class="border-b border-gray-700 pb-3">
                                    <DialogTitle
                                        class="text-center text-xl font-bold bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent">
                                        📜 История изменений
                                    </DialogTitle>
                                    <DialogDescription class="text-center text-gray-400 text-base mt-1">
                                        Последние 10 изменений
                                    </DialogDescription>
                                </DialogHeader>

                                <p v-if="bossHistory.length === 0" class="py-6 text-center text-gray-400">
                                    История пуста
                                </p>
                                <ul v-else class="max-h-[350px] space-y-2 overflow-y-auto py-3">
                                    <li v-for="edit in bossHistory" :key="edit.id"
                                        class="rounded-lg border border-gray-700 bg-gray-800 p-3">
                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <time :datetime="edit.new_time_to_death" class="font-mono text-blue-300">
                                                {{ formatTime(edit.new_time_to_death) }}
                                            </time>
                                            <span class="font-medium text-gray-200">{{ edit.user?.name ?? '—' }}</span>
                                            <time :datetime="edit.created_at" class="text-sm text-gray-400">
                                                {{ formatTime(edit.created_at) }}
                                            </time>
                                        </div>
                                        <p v-if="edit.comment" class="mt-2 break-words text-sm text-gray-300">
                                            {{ edit.comment }}
                                        </p>
                                    </li>
                                </ul>

                                <DialogFooter class="border-t border-gray-700 pt-3">
                                    <DialogClose as-child>
                                        <Button variant="outline"
                                                class="w-full bg-gray-700 hover:bg-gray-600 border-gray-600 text-gray-200 hover:text-white transition-colors text-base py-2">
                                            ✕ Закрыть
                                        </Button>
                                    </DialogClose>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
<style scoped>
.simple-bg {
    background: #4b3458;
}

.respawn-bg {
    background: #914040;
}

.almost-lost-bg {
    background: #323560;
}

.lost-bg {
    background: none;
}
</style>
