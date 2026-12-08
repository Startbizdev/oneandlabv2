import { useLocalSearchParams } from 'expo-router';
import { PatientShareDetailScreen } from '@/features/patient-share/screens/PatientShareDetailScreen';

export default function PatientShareDetailRoute() {
  const { id } = useLocalSearchParams<{ id?: string }>();
  return <PatientShareDetailScreen shareId={typeof id === 'string' ? id : ''} />;
}
