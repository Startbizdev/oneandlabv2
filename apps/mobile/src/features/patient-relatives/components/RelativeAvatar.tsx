import { ProfileAvatar } from '@/components/ui/ProfileAvatar';
import type { PatientRelative } from '../api/patient-relatives.service';
import { useRelativePhotoUri } from '../hooks/use-relative-photo';

/** Photo importée du proche, sinon avatar dessiné (seed + genre). */
export function RelativeAvatar({
  relative,
  size,
}: {
  relative: Pick<PatientRelative, 'id' | 'gender' | 'photo_api_path'>;
  size: number;
}) {
  const photoUri = useRelativePhotoUri(relative.photo_api_path);
  return <ProfileAvatar profileImageUrl={photoUri ?? null} seed={relative.id} gender={relative.gender} size={size} />;
}
