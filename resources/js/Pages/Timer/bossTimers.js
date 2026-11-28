import moment from 'moment';

const RESPAWN_WINDOW_SECONDS = 300;
const MAX_MISSED_RESPAWNS = 5;

function calculateBossTimer(boss, now) {
    const interval = moment.duration(boss.respawn);
    const respawn = moment(boss.time_to_death).add(interval);
    let secondsLeft = respawn.diff(now, 'seconds');
    let cd = 0;

    if (secondsLeft < -RESPAWN_WINDOW_SECONDS) {
        while (respawn.isBefore(now) && cd < MAX_MISSED_RESPAWNS) {
            respawn.add(interval);
            cd++;
        }
        secondsLeft = respawn.diff(now, 'seconds');
    }

    const respawnAt = respawn.valueOf();
    const respawnTime = respawn.format('HH:mm:ss');
    if (secondsLeft >= -RESPAWN_WINDOW_SECONDS && secondsLeft <= 0) {
        return { ...boss, cd, respawnAt, respawnTime, secondsLeft, status: 'Respawn', timeLeft: '00:00:00' };
    }

    if (cd === MAX_MISSED_RESPAWNS || !Number.isFinite(secondsLeft)) {
        return { ...boss, cd, respawnAt, secondsLeft, status: 'lost', timeLeft: 'Lost', respawnTime: 'Lost' };
    }

    const timeLeft = moment.utc(respawn.diff(now)).format('HH:mm:ss');
    return { ...boss, cd, respawnAt, respawnTime, secondsLeft, status: 'lifeless', timeLeft };
}

function sortOrder(boss) {
    if (boss.status === 'lost') return Number.MAX_SAFE_INTEGER;
    return Math.max(0, boss.secondsLeft);
}

export function calculateBossTimers(bosses, now = moment()) {
    return bosses
        .map((boss) => calculateBossTimer(boss, now))
        .sort((first, second) => sortOrder(first) - sortOrder(second));
}
