import { useLocalSearchParams } from 'expo-router';
import { PatientShareCreateScreen } from '@/features/patient-share/screens/PatientShareCreateScreen';

export default function PatientShareCreateRoute() {
  const { appointment, kind } = useLocalSearchParams<{ appointment?: string; kind?: string }>();
  return (
    <PatientShareCreateScreen
      appointmentId={typeof appointment === 'string' ? appointment : ''}
      kind={kind === 'record' ? 'record' : 'opinion'}
    />
  );
}
