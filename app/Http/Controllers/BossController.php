<?php

namespace App\Http\Controllers;

use App\Models\Boss;
use App\Models\BossDeathLog;
use App\Models\UserBossesHiddenRelation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BossController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Timer/Timer', $this->bossLists($request->user()->id));
    }

    public function visible(Request $request): JsonResponse
    {
        return response()->json(['bosses' => $this->visibleBosses($request->user()->id)]);
    }

    public function markDead(int $id, Request $request): JsonResponse
    {
        return $this->recordDeath($id, $request->user()->id, now(), 'По кнопке "Умер!"');
    }

    public function setDeathTime(int $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'time_of_death' => ['required', 'date'],
            'comment' => ['nullable', 'string', 'max:255'],
        ]);

        $deathTime = Carbon::parse($data['time_of_death'])->setTimezone(config('app.timezone'));

        return $this->recordDeath($id, $request->user()->id, $deathTime, $data['comment'] ?? '');
    }

    public function hide(int $id, Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        DB::transaction(function () use ($id, $userId) {
            Boss::query()->lockForUpdate()->findOrFail($id);

            UserBossesHiddenRelation::firstOrCreate(['user_id' => $userId, 'boss_id' => $id]);
        });

        return $this->updatedLists($userId);
    }

    public function unhide(int $id, Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        UserBossesHiddenRelation::where(['user_id' => $userId, 'boss_id' => $id])->delete();

        return $this->updatedLists($userId);
    }

    public function history(int $id): JsonResponse
    {
        return response()->json(BossDeathLog::where('boss_id', $id)
            ->with('user:id,name')
            ->latest('id')
            ->limit(10)
            ->get());
    }

    private function recordDeath(int $bossId, int $userId, CarbonInterface $deathTime, string $comment): JsonResponse
    {
        DB::transaction(function () use ($bossId, $userId, $deathTime, $comment) {
            $boss = Boss::query()->lockForUpdate()->findOrFail($bossId);

            BossDeathLog::create([
                'boss_id' => $boss->id,
                'old_time_to_death' => $boss->time_to_death,
                'new_time_to_death' => $deathTime,
                'comment' => $comment,
                'user_id' => $userId,
            ]);

            $boss->update(['time_to_death' => $deathTime, 'comment' => $comment]);
        });

        return $this->updatedLists($userId);
    }

    private function visibleBosses(int $userId): Collection
    {
        return Boss::whereDoesntHave('hiddenRelations', fn ($query) => $query->where('user_id', $userId))->get();
    }

    private function bossLists(int $userId): array
    {
        return [
            'bosses' => $this->visibleBosses($userId),
            'hiddenBosses' => Boss::whereHas('hiddenRelations', fn ($query) => $query->where('user_id', $userId))->get(),
        ];
    }

    private function updatedLists(int $userId): JsonResponse
    {
        return response()->json(['result' => 'success', ...$this->bossLists($userId)]);
    }
}
