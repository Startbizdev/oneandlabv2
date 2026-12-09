import { useLocalSearchParams } from 'expo-router';
import { PatientShareCreateScreen } from '@/features/patient-share/screens/PatientShareCreateScreen';

export default function PatientShareCreateRoute() {
  const { appointment, patient, kind } = useLocalSearchParams<{ appointment?: string; patient?: string; kind?: string }>();
  return (
    <PatientShareCreateScreen
      appointmentId={typeof appointment === 'string' ? appointment : ''}
      patientId={typeof patient === 'string' ? patient : ''}
      kind={kind === 'record' ? 'record' : 'opinion'}
    />
  );
}
