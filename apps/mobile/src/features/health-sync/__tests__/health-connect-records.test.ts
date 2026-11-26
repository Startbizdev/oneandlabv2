import { healthConnectRecordsToMetrics } from '../native/read-android-health';
import { ANDROID_READ_RECORD_TYPES } from '../native/health-authorization';

const NOW = '2026-11-26T10:00:00.000Z';

describe('Health Connect', () => {
  it('ne demande que le poids et la fréquence cardiaque (portée minimale Google Play)', () => {
    expect([...ANDROID_READ_RECORD_TYPES]).toEqual(['Weight', 'HeartRate']);
  });

  it('lit le poids dans weight.inKilograms', () => {
    const metrics = healthConnectRecordsToMetrics(
      'weight',
      'kg',
      [{ time: '2026-11-25T08:00:00.000Z', weight: { inKilograms: 72.46, inGrams: 72460 }, metadata: { id: 'w1' } }],
      NOW,
    );
    expect(metrics).toEqual([
      {
        metric_type: 'weight',
        value: 72.5,
        unit: 'kg',
        recorded_at: '2026-11-25T08:00:00.000Z',
        external_id: 'android:weight:w1',
      },
    ]);
  });

  it('crée une mesure par échantillon de fréquence cardiaque', () => {
    const metrics = healthConnectRecordsToMetrics(
      'heart_rate',
      'bpm',
      [
        {
          startTime: '2026-11-25T09:00:00.000Z',
          metadata: { id: 'h1' },
          samples: [
            { time: '2026-11-25T09:00:00.000Z', beatsPerMinute: 64 },
            { time: '2026-11-25T09:01:00.000Z', beatsPerMinute: 0 },
            { time: '2026-11-25T09:02:00.000Z', beatsPerMinute: 70 },
          ],
        },
      ],
      NOW,
    );
    expect(metrics.map((m) => [m.value, m.recorded_at, m.external_id])).toEqual([
      [64, '2026-11-25T09:00:00.000Z', 'android:heart_rate:h1:0'],
      [70, '2026-11-25T09:02:00.000Z', 'android:heart_rate:h1:2'],
    ]);
  });

  it('garde les 500 mesures les plus récentes', () => {
    const samples = Array.from({ length: 620 }, (_, i) => ({
      time: new Date(Date.UTC(2026, 10, 1) + i * 60_000).toISOString(),
      beatsPerMinute: 60 + (i % 20),
    }));
    const metrics = healthConnectRecordsToMetrics('heart_rate', 'bpm', [{ metadata: { id: 'h' }, samples }], NOW);
    expect(metrics).toHaveLength(500);
    expect(metrics[499].recorded_at).toBe(samples[619].time);
  });
});
