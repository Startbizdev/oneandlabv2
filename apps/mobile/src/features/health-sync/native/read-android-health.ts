import type { HealthBatchMetricInput } from '@oneandlab/shared-types';
import type { HealthReadResult } from './read-health-metrics';
import { requestDeviceHealthAuthorization } from './health-authorization';

const DAY_MS = 24 * 60 * 60 * 1000;

/** Même plafond qu'Apple Santé : les mesures les plus récentes suffisent aux courbes sur 30 jours. */
const MAX_METRICS_PER_TYPE = 500;

type HealthConnectRow = Record<string, unknown>;

function positive(value: unknown): number | null {
  const n = Number(value);
  return Number.isFinite(n) && n > 0 ? n : null;
}

/**
 * Enregistrements Health Connect → mesures Cary. Poids : `weight.inKilograms` (objet Mass) ;
 * fréquence cardiaque : une mesure par échantillon `samples[].beatsPerMinute`.
 */
export function healthConnectRecordsToMetrics(
  metric: HealthBatchMetricInput['metric_type'],
  unit: string,
  records: readonly HealthConnectRow[],
  fallbackTime: string,
): HealthBatchMetricInput[] {
  const out: HealthBatchMetricInput[] = [];
  const push = (value: number | null, time: unknown, id: string) => {
    if (value == null) return;
    const date = new Date(String(time ?? fallbackTime));
    if (Number.isNaN(date.getTime())) return;
    out.push({
      metric_type: metric,
      value,
      unit,
      recorded_at: date.toISOString(),
      external_id: `android:${metric}:${id}`,
    });
  };

  for (const row of records) {
    const recordId = (row.metadata as { id?: string } | undefined)?.id;
    if (metric === 'weight') {
      const mass = row.weight as { inKilograms?: number } | number | undefined;
      const kg = positive(typeof mass === 'object' ? mass?.inKilograms : mass);
      push(kg == null ? null : Math.round(kg * 10) / 10, row.time, recordId ?? `${row.time}:${kg}`);
    } else if (metric === 'heart_rate') {
      const samples = (row.samples as Array<{ beatsPerMinute?: number; time?: string }> | undefined) ?? [];
      samples.forEach((sample, index) => {
        const bpm = positive(sample.beatsPerMinute);
        push(bpm, sample.time ?? row.startTime, `${recordId ?? row.startTime}:${index}`);
      });
    }
  }
  out.sort((a, b) => a.recorded_at.localeCompare(b.recorded_at));
  return out.slice(-MAX_METRICS_PER_TYPE);
}

/**
 * Lecture Health Connect (Android). Build natif react-native-health-connect requis.
 */
export async function readAndroidHealthMetrics(days: number): Promise<HealthReadResult> {
  const auth = await requestDeviceHealthAuthorization();
  if (!auth.ok) {
    return { available: false, reason: auth.reason, metrics: [] };
  }

  try {
    const HealthConnect = require('react-native-health-connect') as {
      readRecords?: (
        type: string,
        options: { timeRangeFilter: { operator: string; startTime: string; endTime: string } },
      ) => Promise<{ records?: Array<Record<string, unknown>> }>;
    };

    if (!HealthConnect?.readRecords) {
      return {
        available: false,
        reason: 'Health Connect indisponible — utilisez un build Cary natif.',
        metrics: [],
      };
    }

    const startTime = new Date(Date.now() - days * DAY_MS).toISOString();
    const endTime = new Date().toISOString();
    const timeRangeFilter = { operator: 'between', startTime, endTime };
    const metrics: HealthBatchMetricInput[] = [];

    const mapType: Array<{ record: string; metric: HealthBatchMetricInput['metric_type']; unit: string }> = [
      { record: 'Weight', metric: 'weight', unit: 'kg' },
      { record: 'HeartRate', metric: 'heart_rate', unit: 'bpm' },
    ];

    const granted = new Set(auth.grantedRecordTypes ?? []);
    for (const m of mapType) {
      if (!granted.has(m.record)) continue;
      const result = await HealthConnect.readRecords(m.record, { timeRangeFilter });
      const records = result?.records ?? [];

      metrics.push(...healthConnectRecordsToMetrics(m.metric, m.unit, records, endTime));
    }

    return { available: true, permissions: { health_connect: true }, metrics };
  } catch (e) {
    return {
      available: false,
      reason: e instanceof Error ? e.message : 'Lecture Health Connect impossible.',
      metrics: [],
    };
  }
}
