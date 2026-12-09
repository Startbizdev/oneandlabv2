import { useCallback } from 'react';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useQuery } from '@tanstack/react-query';
import { AppointmentConversationScreen } from '@/features/appointments/screens/AppointmentConversationScreen';
import { fetchPatientShare, patientShareQueryKey } from '@/features/patient-share/api/patient-share.service';

/** Discussion d'un partage : même messagerie que celle d'un rendez-vous, fil propre aux deux professionnels. */
export default function PatientShareDiscussionRoute() {
  const { id } = useLocalSearchParams<{ id?: string }>();
  const shareId = typeof id === 'string' ? id : '';
  const router = useRouter();
  const share = useQuery({
    queryKey: patientShareQueryKey(shareId),
    queryFn: () => fetchPatientShare(shareId),
    enabled: shareId !== '',
    retry: false,
  });
  const content = share.data;
  const other = content ? (content.is_sharer ? content.share.recipient.label ?? content.share.recipient.first_name : content.sharer) : '';
  const onLeave = useCallback(() => {
    if (router.canGoBack()) router.back();
    else router.replace({ pathname: '/profile/partages/[id]', params: { id: shareId } });
  }, [router, shareId]);

  return <AppointmentConversationScreen share={{ id: shareId, title: other || 'Discussion', onLeave }} />;
}
