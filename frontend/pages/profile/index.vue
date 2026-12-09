<template>
  <!-- La session (et donc le rôle) n'existe que dans le navigateur : sans elle, le serveur afficherait
       la mise en page d'un autre espace avant la bascule. Page blanche neutre jusqu'à la lecture du rôle. -->
  <ClientOnly>
    <template #fallback>
      <div class="min-h-dvh bg-white dark:bg-gray-950" aria-busy="true" />
    </template>
  <NuxtLayout :name="user?.role === 'patient' ? 'patient' : 'dashboard'">
    <AppPageShell class="space-y-6" :header-bleed="user?.role === 'patient' ? 'patient' : 'dashboard'">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false"
      :title="recordHeaderTitle"
      :description="isPatientRecordView || isAdminUserView ? undefined : profilePageDescription"
      :badge="isPatientRecordView && isAdmin ? 'Patient' : isAdminUserView ? adminUserRoleLabel : undefined"
      :wide-actions="isPatientRecordView || isAdminUserView"
      badge-color="neutral"
    >
      <template v-if="isAdminUserView" #description>
        <span class="flex flex-wrap gap-x-2.5 gap-y-1 tabular-nums">
          <span v-for="(part, i) in adminUserMetaParts" :key="part" class="inline-flex items-center gap-2.5">
            <span v-if="i > 0" class="text-gray-300 dark:text-gray-600" aria-hidden="true">·</span>{{ part }}
          </span>
        </span>
      </template>
      <template v-else-if="isPatientRecordView" #description>
        <span class="flex flex-wrap gap-x-2.5 gap-y-1 tabular-nums">
          <span v-for="(part, i) in recordMetaParts" :key="part" class="inline-flex items-center gap-2.5">
            <span v-if="i > 0" class="text-gray-300 dark:text-gray-600" aria-hidden="true">·</span>{{ part }}
          </span>
        </span>
        <span v-if="recordAllergies" class="mt-2.5 flex">
          <UBadge color="warning" variant="subtle" icon="i-lucide-triangle-alert" class="whitespace-normal">
            Allergies : {{ recordAllergies }}
          </UBadge>
        </span>
      </template>
      <template #actions>
        <div v-if="isPatientRecordView" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
          <template v-if="shareRestricted">
            <UButton v-if="newAppointmentPath" color="neutral" variant="outline" icon="i-lucide-calendar-plus" :to="newAppointmentPath" class="max-sm:order-1">
              Créer un rendez-vous
            </UButton>
            <UButton
              v-if="receivedShare"
              color="primary"
              icon="i-lucide-message-circle"
              class="max-sm:w-full max-sm:justify-center"
              @click="openShareChat(receivedShare.share_id, receivedShare.shared_by)"
            >
              Discuter avec {{ receivedShare.shared_by.split(',')[0] }}
            </UButton>
          </template>
          <template v-else>
            <UButton v-if="canEditPatientRecord" color="neutral" variant="outline" icon="i-lucide-pencil" @click="openRecordEdit">
              Modifier
            </UButton>
            <UButton v-if="canShareRecord" color="neutral" variant="outline" icon="i-lucide-share-2" :to="`/partages/nouveau?patient=${encodeURIComponent(effectiveUserId)}&kind=record`">
              <span class="sm:hidden">Partager</span><span class="max-sm:hidden">Partager le dossier</span>
            </UButton>
            <UDropdownMenu v-if="recordMoreItems.length" :items="recordMoreItems" :content="{ align: 'end' }">
              <UButton color="neutral" variant="outline" square icon="i-lucide-ellipsis" aria-label="Plus d’actions" />
            </UDropdownMenu>
            <UButton
              v-if="recordPrimaryAction"
              color="primary"
              :icon="recordPrimaryAction.icon"
              :to="recordPrimaryAction.to"
              class="max-sm:order-first max-sm:w-full max-sm:justify-center"
            >
              {{ recordPrimaryAction.label }}
            </UButton>
          </template>
        </div>
        <div v-else-if="isAdminUserView" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
          <UDropdownMenu :items="adminUserMoreItems" :content="{ align: 'end' }">
            <UButton color="neutral" variant="outline" square icon="i-lucide-ellipsis" aria-label="Plus d’actions" />
          </UDropdownMenu>
          <UButton
            color="primary"
            icon="i-lucide-check"
            :loading="saving"
            class="max-sm:order-first max-sm:flex-1 max-sm:justify-center"
            @click="() => { void saveAll() }"
          >
            Enregistrer les modifications
          </UButton>
        </div>
        <div v-else class="flex items-center gap-2">
          <UButton
            v-if="(editingUserId || newPreleveurMode) && user?.role === 'super_admin'"
            variant="ghost"
            size="sm"
            to="/admin/users?restore=1"
            icon="i-lucide-arrow-left"
          >
            Retour aux utilisateurs
          </UButton>
          <UButton
            v-else-if="(newPatientMode || (editingUserId && staffManagesPatients))"
            variant="ghost"
            size="sm"
            :to="patientsListPath"
            icon="i-lucide-arrow-left"
          >
            Retour aux patients
          </UButton>
          <UButton
            v-else-if="editingUserId || newPreleveurMode"
            variant="ghost"
            size="sm"
            :to="role === 'subaccount' ? '/lab/subaccounts' : '/lab/preleveurs'"
            icon="i-lucide-arrow-left"
          >
            {{ role === 'subaccount' ? 'Retour aux sous-comptes' : 'Retour aux préleveurs' }}
          </UButton>
          <UButton
            v-if="editingUserId && (user?.role === 'pro' || user?.role === 'nurse')"
            :to="`/${user.role}/commandes-pharmacie/new?patient_id=${encodeURIComponent(editingUserId)}`"
            color="primary"
            size="sm"
            icon="i-lucide-pill"
          >
            Nouvelle commande
          </UButton>
          <UButton
            v-if="publicProfileForm.public_slug && !newPreleveurMode && !newPatientMode && !loading && !profileLoadError"
            :to="publicProfileUrl"
            target="_blank"
            variant="outline"
            size="sm"
            icon="i-lucide-external-link"
          >
            {{ editingUserId ? 'Voir le profil public' : 'Voir mon profil public' }}
          </UButton>
        </div>
      </template>
    </AppPageHeader>
    </template>

      <ClientOnly>
        <template #fallback>
          <ProfileLoadingSkeleton />
        </template>
        <div>
      <ProfileLoadingSkeleton v-if="loading" />

      <ListLoadError v-else-if="profileLoadError" title="Profil indisponible" :description="profileLoadError" :loading="loading" @retry="loadProfile" />
      <!-- Pro : création d'un patient (POST /patients) — colonne gauche formulaire, droite documents + bouton -->
      <div v-else-if="newPatientMode" class="w-full space-y-6">
        <UAlert v-if="createdPatientId" color="info" title="Patient enregistré" description="Les informations du patient sont enregistrées. Terminez l’envoi des documents pour poursuivre vers le rendez-vous." />
        <div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-6 lg:gap-8">
          <!-- Colonne gauche : formulaire (sans bouton) ; ProfilePersonalInfo est déjà une carte -->
          <div class="min-w-0">
            <UForm id="pro-create-patient-form" :state="profileFormSafe" @submit.prevent="void saveProfile()" class="space-y-6">
              <fieldset :disabled="saving || !!createdPatientId">
              <ProfilePersonalInfo
                ref="personalInfoRef"
                :model-value="profileFormSafe"
                @update:model-value="onProfileFormUpdate"
                role="patient"
                :no-actions="true"
                :email-readonly="false"
                :email-optional="true"
                @save="saveProfile()"
                @reset="() => {}"
              />
              </fieldset>
              <div class="flex justify-end gap-2 pt-4">
                <UButton variant="ghost" :to="patientsListPath">Annuler</UButton>
              </div>
            </UForm>
          </div>
          <!-- Colonne droite : documents médicaux (ajoutables à la création) + bouton en dessous -->
          <div class="space-y-6 lg:sticky lg:top-6 h-fit min-w-0 overflow-hidden">
            <ProfileDocuments
              :inert="saving"
              :documents="documents"
              :is-loading="loadingDocuments"
              :uploading-type="uploadingDocument"
              :downloading-document-id="downloadingDocumentId"
              :error="documentError"
              :load-error="documentsLoadError"
              @retry="loadDocuments"
              @upload="handleDocumentUpload"
              @download="(id, fileName) => downloadDocument(id, fileName)"
              @update:error="documentError = $event"
            />
            <div class="pt-2 flex flex-col gap-3">
              <div
                id="profile-new-patient-consent"
                class="rounded-xl border border-default bg-elevated/40 p-4 scroll-mt-28"
              >
                <UCheckbox
                  v-model="newPatientBookingConsent"
                  :disabled="saving || !!createdPatientId"
                  :label="STAFF_PATIENT_BOOKING_CONSENT_LABEL"
                  :ui="{ label: 'text-sm font-medium leading-snug text-default' }"
                />
              </div>
              <UButton
                form="pro-create-patient-form"
                type="submit"
                size="xl"
                color="primary"
                icon="i-lucide-user-plus"
                :loading="saving"
                :disabled="!proCanSubmitCreatePatient || saving"
                class="font-medium text-base py-4 w-full justify-center"
              >
                {{ createdPatientId ? 'Terminer le dossier' : 'Créer le patient' }}
              </UButton>
            </div>
          </div>
        </div>
      </div>

      <!-- Fiche patient vue par un soignant, un labo, une pharmacie ou l'admin : lecture d'abord, onglets + colonne d'infos. -->
      <template v-else-if="isPatientRecordView">
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem] xl:items-start">
          <section class="min-w-0 overflow-hidden rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800" aria-label="Dossier du patient">
            <RecordTabs v-model="recordTab" :tabs="recordTabs" label="Dossier du patient" />
            <RecordAppointmentsTable
              v-if="recordTab === 'rdv'"
              :appointments="recordHistory.appointments.value"
              :loading="recordHistory.loading.value"
              :error="recordHistory.error.value"
              :detail-base-path="shareRestricted ? null : recordAppointmentBasePath"
              @retry="recordHistory.reload"
            />
            <PatientTransmissionsPanel
              v-else-if="recordTab === 'trans'"
              embedded
              :read-only="shareRestricted"
              :patient-id="effectiveUserId"
            />
            <template v-else-if="recordTab === 'ordo'">
              <RecordDocumentsTable
                :appointments="recordHistory.appointments.value"
                :loading="recordHistory.loading.value"
                :compact-empty="showStaffCareTeamPanels && !shareRestricted"
              />
              <div v-if="showStaffCareTeamPanels && !shareRestricted" class="border-t border-default">
                <PatientPrescriptionsSection
                  embedded
                  :patient-id="effectiveUserId"
                  :role-base="staffPrescriptionsRoleBase"
                  :prescription-kind="staffPrescriptionKind"
                />
              </div>
            </template>
            <PatientHealthRecordPanel
              v-else-if="recordTab === 'carnet'"
              embedded
              :patient-id="effectiveUserId"
              :editable="showStaffPatientHealthRecord"
              :clinical-vitals="showStaffClinicalVitals"
            />
            <ProfileDocuments
              v-else-if="recordTab === 'docs'"
              embedded
              :read-only="pharmacyUiFlags?.is_pharmacy_account === true"
              :documents="documents"
              :is-loading="loadingDocuments"
              :uploading-type="uploadingDocument"
              :downloading-document-id="downloadingDocumentId"
              :error="documentError"
              :load-error="documentsLoadError"
              @retry="loadDocuments"
              @upload="handleDocumentUpload"
              @download="(id, fileName) => downloadDocument(id, fileName)"
              @update:error="documentError = $event"
            />
            <PatientPharmacyOrdersSection
              v-else-if="recordTab === 'pharma'"
              embedded
              :limit="10"
              :patient-id="effectiveUserId"
              :relative-id="editingRelativeId"
            />
          </section>

          <aside class="grid grid-cols-1 gap-5 md:grid-cols-2 md:items-start xl:sticky xl:top-6 xl:grid-cols-1" aria-label="Informations du patient">
            <AdminAccountCard
              v-if="isAdmin"
              :status="adminAccountStatus"
              :created-at="adminEditedUser?.created_at ?? null"
              :last-incident-at="adminEditedUser?.last_incident_at ?? null"
              :incidents="adminIncidents"
              :incident-label="adminGetIncidentLabel"
              :banned="adminIsBanned"
              :loading="adminModerationLoading"
              @suspend="() => { void adminSuspendUser(7) }"
              @ban="() => { void adminBanUser() }"
              @unban="() => { void adminUnbanUser() }"
            />
            <RecordContactCard
              ref="recordContactRef"
              :address="profileFormSafe.address?.label ?? null"
              :complement="profileFormSafe.address_complement"
              :phone="profileFormSafe.phone"
              :phone-label="editingRelativeId ? null : 'Patient'"
              :email="profileFormSafe.email"
              :phones-patient-id="showStaffPatientClinicalFile ? effectiveUserId : null"
            />
            <RecordSharesCard
              v-if="patientShare && (patientShare.received.length || patientShare.sent.length)"
              :shares="patientShare"
              @changed="onShareChanged"
              @chat="openShareChat"
            />
            <RecordOpinionsCard v-if="patientShare?.opinions?.length" :opinions="patientShare.opinions" />
          </aside>
        </div>

        <USlideover
          v-model:open="recordEditOpen"
          :title="isAdmin ? 'Modifier le compte' : 'Modifier la fiche'"
          :description="recordHeaderTitle"
          :ui="{ content: 'w-full sm:max-w-xl', body: 'space-y-6', footer: 'justify-end gap-2' }"
        >
          <template #body>
            <ProfilePersonalInfo
              ref="personalInfoRef"
              embedded
              :model-value="profileFormSafe"
              :role="role ?? ''"
              :no-actions="true"
              :email-readonly="true"
              :emploi-locked="!isAdmin"
              @update:model-value="onProfileFormUpdate"
              @save="onSavePersonalInfo"
              @reset="resetForm"
            />
            <PatientPhonesPanel
              v-if="showStaffPatientClinicalFile"
              :patient-id="effectiveUserId"
              :editable="canEditPatientPhones"
            />
            <div v-if="isProEditingPatient && isEditingRelativeProfile" class="rounded-xl border border-default bg-elevated/40 p-4">
              <UCheckbox
                v-model="relativeEditBookingConsent"
                :disabled="saving"
                :label="STAFF_PATIENT_BOOKING_CONSENT_LABEL"
                :ui="{ label: 'text-sm font-medium leading-snug text-default' }"
              />
            </div>
          </template>
          <template #footer>
            <UButton color="neutral" variant="outline" :disabled="saving" @click="() => { resetForm(); recordEditOpen = false }">Annuler</UButton>
            <UButton
              color="primary"
              icon="i-lucide-check"
              :loading="saving"
              :disabled="isProEditingPatient && isEditingRelativeProfile && !relativeEditBookingConsent"
              @click="saveRecordEdit"
            >
              Enregistrer
            </UButton>
          </template>
        </USlideover>

        <PatientShareChatSheet
          v-model:open="shareChatOpen"
          :share-id="shareChat?.id ?? null"
          :peer="shareChat?.peer ?? ''"
          :patient-short-name="recordShortName"
        />
      </template>

      <!-- Patient, son propre profil : identité et sécurité à gauche ; photo, documents et soignants à droite ;
           un seul enregistrement (photo, informations, documents en attente) dans une barre toujours visible. -->
      <template v-else-if="isPatient && !editingUserId">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,380px)] lg:grid-rows-[auto_1fr] lg:gap-x-8 lg:items-start">
          <div class="min-w-0 lg:col-start-1 lg:row-start-1">
            <ProfilePersonalInfo
              ref="personalInfoRef"
              :model-value="profileFormSafe"
              @update:model-value="onProfileFormUpdate"
              :role="role ?? ''"
              :no-actions="true"
              :email-readonly="true"
              :emploi-locked="true"
              @save="onSavePersonalInfo"
              @reset="resetForm"
            />
          </div>
          <div class="flex min-w-0 flex-col gap-6 lg:col-start-2 lg:row-span-2 lg:row-start-1">
            <UCard id="photo" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <CardHeader title="Photo de profil" description="Visible par les soignants qui vous suivent." />
              </template>
              <ProfileImagesBlock
                v-model:profile-image="publicProfileForm.profile_image_url"
                v-model:cover-image="publicProfileForm.cover_image_url"
                :show-cover="false"
                compact
              />
            </UCard>
            <ProfileDocuments
              :documents="documents"
              :is-loading="loadingDocuments"
              :uploading-type="uploadingDocument"
              :downloading-document-id="downloadingDocumentId"
              :error="documentError"
              :load-error="documentsLoadError"
              @retry="loadDocuments"
              @upload="handleDocumentUpload"
              @download="(id, fileName) => downloadDocument(id, fileName)"
              @update:error="documentError = $event"
            />
            <PatientCareOriginSettings />
          </div>
          <div id="securite" class="min-w-0 scroll-mt-20 lg:col-start-1 lg:row-start-2">
            <ProfileAccountSecurity />
          </div>
        </div>
        <div class="sticky bottom-0 z-20 -mx-4 -mb-4 mt-6 border-t border-line md:-mb-6 bg-white/95 px-4 py-3 backdrop-blur supports-[backdrop-filter]:bg-white/80 md:-mx-6 md:px-6 dark:bg-gray-950/95">
          <div class="flex items-center justify-end gap-3">
            <UButton color="primary" size="lg" icon="i-lucide-save" :loading="saving" class="max-sm:w-full max-sm:justify-center" @click="() => { void saveAll() }">
              Enregistrer mon profil
            </UButton>
          </div>
        </div>
      </template>

      <template v-else>
        <ProfileSectionNav v-if="showProfileSectionNav" :items="profileSectionNavItems" />
        <!-- Grille : pro seul → 100 %. Édition patient avec historique → rail historique gauche | formulaire centre | docs / modération droite -->
        <div
          class="grid grid-cols-1 gap-6 lg:gap-8"
          :class="profilePatientLayoutGridClass"
        >
          <!-- Historique patient : colonne gauche en desktop ; après le dossier principal sur mobile -->
          <aside
            v-if="showPatientProfileHistory"
            class="order-2 min-w-0 lg:order-1 lg:self-start lg:sticky lg:top-6 lg:max-h-[min(calc(100dvh-5rem),72rem)] lg:overflow-x-hidden lg:overflow-y-auto lg:overscroll-contain lg:pr-2 lg:[scrollbar-gutter:stable]"
          >
            <div class="space-y-6">
              <PatientAppointmentHistorySection
                :patient-id="effectiveUserId"
                :relative-id="editingRelativeId"
              />
              <PatientPharmacyOrdersSection
                :patient-id="effectiveUserId"
                :relative-id="editingRelativeId"
              />
            </div>
          </aside>

          <!-- Colonne formulaire et sections principales (gap : les marges space-y étaient annulées par le fieldset m-0) -->
          <div class="order-1 flex min-w-0 flex-col gap-6 lg:order-2 lg:gap-8">
            <RelativePhotoManager
              v-if="isAdmin && editingRelativeId"
              :relative-id="editingRelativeId"
              :first-name="profileFormSafe.first_name"
              :last-name="profileFormSafe.last_name"
            />
            <!-- Patient partagé par un confrère : identité en lecture seule (le serveur refuse aussi la modification). -->
            <fieldset id="identite" :disabled="shareRestricted" class="scroll-mt-20 m-0 min-w-0 border-0 p-0">
            <ProfilePersonalInfo
              ref="personalInfoRef"
              :model-value="profileFormSafe"
              @update:model-value="onProfileFormUpdate"
              :role="role ?? ''"
              :no-actions="true"
              :description="editingUserId || newPreleveurMode ? 'Coordonnées et informations de contact.' : undefined"
              :email-readonly="!newPreleveurMode"
              :emploi-locked="!isAdmin"
              @save="onSavePersonalInfo"
              @reset="resetForm"
            />
            </fieldset>

            <!-- Zone de couverture (nurse, lab, subaccount) — colonne principale, grande carte + édition plein écran -->
            <ProfileCoverageZonePanel
              v-if="hasCoverageZone"
              id="secteur"
              class="scroll-mt-20"
              :third-person="!!editingUserId"
              :lat="profileForm.address?.lat != null ? Number(profileForm.address.lat) : null"
              :lng="profileForm.address?.lng != null ? Number(profileForm.address.lng) : null"
              :half-side-km="coverageHalfSideKm"
              :max-half-side-km="maxRadiusKm"
              :vertices="coverageVertices"
              :saving="savingCoverage"
              :discovery-hint="isNurseOnDiscovery && maxRadiusKm <= 20 ? 'Offre Découverte : zone limitée à 20 km du centre au bord.' : null"
              :discovery-link="isNurseOnDiscovery && maxRadiusKm <= 20 ? '/nurse/abonnement' : null"
              @save="onCoverageEditorSave"
            />

            <div id="securite" class="scroll-mt-20">
              <ProfileAccountSecurity v-if="!editingUserId && !newPatientMode && !newPreleveurMode" />
            </div>
            <template v-if="isProOwnProfile">
              <UCard id="photo" class="scroll-mt-20 overflow-hidden">
                <template #header>
                  <CardHeader
                    icon="i-lucide-image"
                    title="Photo de profil"
                    description="Photo affichée sur votre compte et utile à l’identification auprès des patients."
                  />
                </template>
                <ProfileImagesBlock
                  v-model:profile-image="publicProfileForm.profile_image_url"
                  v-model:cover-image="publicProfileForm.cover_image_url"
                  profile-label="Photo de profil"
                  profile-icon="i-lucide-user"
                  :show-cover="false"
                />
              </UCard>

              <UCard id="presentation" class="scroll-mt-20 overflow-hidden">
                <template #header>
                  <div class="flex items-start gap-3">
                    <div>
                      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Présentation</h2>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                        Quelques lignes sur votre activité ou votre cabinet (facultatif).
                      </p>
                    </div>
                  </div>
                </template>
                <UFormField label="Texte de présentation" name="biography_pro">
                  <UTextarea
                    v-model="publicProfileForm.biography"
                    :rows="5"
                    placeholder="Ex. Médecin généraliste, consultations sur rendez-vous…"
                    :disabled="saving"
                    class="w-full"
                  />
                </UFormField>
              </UCard>

              <UCard id="liens" class="scroll-mt-20 overflow-hidden">
                <template #header>
                  <div class="flex items-start gap-3">
                    <div>
                      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Site web et réseaux</h2>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                        Liens optionnels (cabinet, LinkedIn, etc.).
                      </p>
                    </div>
                  </div>
                </template>
                <div class="grid w-full min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                  <UFormField label="Site internet" name="website_url_pro" class="w-full min-w-0 sm:col-span-2">
                    <UInput
                      v-model="publicProfileForm.website_url"
                      type="url"
                      icon="i-lucide-globe"
                      placeholder="https://…"
                      :disabled="saving"
                      class="w-full"
                    />
                  </UFormField>
                  <UFormField label="Facebook" name="social_facebook_pro" class="w-full min-w-0">
                    <UInput
                      :model-value="publicProfileForm.social_links?.facebook"
                      icon="i-simple-icons-facebook"
                      placeholder="URL de la page"
                      :disabled="saving"
                      class="w-full"
                      @update:model-value="setSocialLink('facebook', $event)"
                    />
                  </UFormField>
                  <UFormField label="LinkedIn" name="social_linkedin_pro" class="w-full min-w-0">
                    <UInput
                      :model-value="publicProfileForm.social_links?.linkedin"
                      icon="i-simple-icons-linkedin"
                      placeholder="URL du profil"
                      :disabled="saving"
                      class="w-full"
                      @update:model-value="setSocialLink('linkedin', $event)"
                    />
                  </UFormField>
                  <UFormField label="Instagram" name="social_instagram_pro" class="w-full min-w-0 sm:col-span-2">
                    <UInput
                      :model-value="publicProfileForm.social_links?.instagram"
                      icon="i-simple-icons-instagram"
                      placeholder="URL du profil"
                      :disabled="saving"
                      class="w-full"
                      @update:model-value="setSocialLink('instagram', $event)"
                    />
                  </UFormField>
                </div>
              </UCard>

            </template>

            <!-- Lab : rattacher le préleveur au lab ou à un sous-compte (création + édition) -->
            <UCard v-if="showPreleveurLabSelector" class="overflow-hidden">
              <template #header>
                <div class="flex items-center gap-2">
                  <UIcon name="i-lucide-building-2" class="w-5 h-5 text-primary" />
                  <span class="font-semibold text-gray-900 dark:text-white">Rattachement</span>
                </div>
              </template>
              <UFormField label="Rattacher à">
                <USelectMenu
                  v-model="preleveurLabId"
                  :items="preleveurLabSelectItems"
                  value-key="value"
                  placeholder="Laboratoire (moi)"
                  size="md"
                  color="primary"
                  variant="soft"
                  class="w-full min-w-0"
                  :search-input="{ placeholder: 'Rechercher...' }"
                  :filter-fields="['label']"
                />
                <p class="text-xs text-muted mt-1">Le préleveur sera assigné à votre laboratoire ou à un de vos sous-comptes.</p>
              </UFormField>
            </UCard>

            <!-- Admin : modifier le laboratoire assigné à un préleveur (tous les labos + sous-comptes) -->
            <UCard v-if="showAdminPreleveurLabSelector" class="overflow-hidden">
              <template #header>
                <div class="flex items-center gap-2">
                  <UIcon name="i-lucide-building-2" class="w-5 h-5 text-primary" />
                  <span class="font-semibold text-gray-900 dark:text-white">Laboratoire assigné</span>
                </div>
              </template>
              <UFormField label="Rattacher ce préleveur à">
                <USelectMenu
                  v-model="adminPreleveurLabId"
                  :items="adminPreleveurLabSelectItems"
                  value-key="value"
                  :placeholder="adminPreleveurLabLabel || 'Choisir un laboratoire ou sous-compte...'"
                  size="md"
                  color="primary"
                  variant="soft"
                  class="w-full min-w-0"
                  :search-input="{ placeholder: 'Rechercher un labo...' }"
                  :filter-fields="['label']"
                />
                <p class="text-xs text-muted mt-1">Laboratoire ou sous-compte auquel ce préleveur est rattaché.</p>
              </UFormField>
            </UCard>

            <!-- Section Présentation (nurse, subaccount) : biographie + infirmier: expérience & diplômes -->
            <UCard v-if="(hasPublicProfile || isPreleveur) && !isProOwnProfile" id="presentation" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <div class="flex items-start gap-3">
                  <div>
                    <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Présentation</h2>
                    <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                      {{ editingUserId ? 'Biographie affichée sur la fiche publique' : 'Biographie pour votre fiche publique' }}
                    </p>
                  </div>
                </div>
              </template>
              <UFormField label="Biographie" name="biography">
                <UTextarea
                  v-model="publicProfileForm.biography"
                  :rows="4"
                  :placeholder="isSubaccount ? 'Présentez votre laboratoire...' : 'Présentez-vous en quelques lignes...'"
                  :disabled="saving"
                  class="w-full"
                />
              </UFormField>
              <div v-if="!isProOwnProfile" class="mt-4 grid w-full min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                <UFormField label="Site internet" class="sm:col-span-2">
                  <UInput v-model="publicProfileForm.website_url" type="url" icon="i-lucide-globe" placeholder="https://…" :disabled="saving" class="w-full" />
                </UFormField>
                <UFormField label="Facebook">
                  <UInput :model-value="publicProfileForm.social_links?.facebook" placeholder="https://…" :disabled="saving" class="w-full" @update:model-value="setSocialLink('facebook', $event)" />
                </UFormField>
                <UFormField label="LinkedIn">
                  <UInput :model-value="publicProfileForm.social_links?.linkedin" placeholder="https://…" :disabled="saving" class="w-full" @update:model-value="setSocialLink('linkedin', $event)" />
                </UFormField>
                <UFormField label="Instagram">
                  <UInput :model-value="publicProfileForm.social_links?.instagram" placeholder="https://…" :disabled="saving" class="w-full" @update:model-value="setSocialLink('instagram', $event)" />
                </UFormField>
              </div>
              <template v-if="isNurse">
                <UFormField label="Années d'expérience" name="years_experience" class="mt-4">
                  <USelect
                    :model-value="publicProfileForm.years_experience ?? undefined"
                    @update:model-value="publicProfileForm.years_experience = $event ?? null"
                    :items="YEARS_EXPERIENCE_OPTIONS"
                    value-key="value"
                    placeholder="Sélectionnez"
                    :disabled="saving"
                    class="w-full min-w-[220px]"
                  />
                </UFormField>
                <UFormField label="Diplômes et formations" name="nurse_qualifications" class="mt-4">
                  <p class="text-xs text-muted mb-2">Sélectionnez les diplômes et formations que vous souhaitez afficher sur votre fiche publique.</p>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 max-h-64 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                    <label
                      v-for="q in NURSE_QUALIFICATIONS"
                      :key="q.code"
                      class="flex items-center gap-2 cursor-pointer"
                    >
                      <UCheckbox
                        :model-value="q.code === 'AUTRE' ? hasOtherQualificationChecked : (publicProfileForm.nurse_qualifications || []).includes(q.code)"
                        :disabled="saving"
                        @update:model-value="toggleNurseQualification(q.code, $event === true)"
                      />
                      <span class="text-sm">{{ q.label }}</span>
                    </label>
                  </div>
                  <!-- Autre formation : champs personnalisés avec bouton + -->
                  <div v-if="hasOtherQualificationChecked" class="mt-4 space-y-3 rounded-lg border border-gray-200 dark:border-gray-700 p-4 bg-gray-50/50 dark:bg-gray-800/30">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Autres formations (précisez)</p>
                    <div v-for="(_, idx) in otherFormationsList" :key="idx" class="flex gap-2">
                      <UInput
                        :model-value="otherFormationsList[idx]"
                        placeholder="Ex. Formation spécifique..."
                        :disabled="saving"
                        class="flex-1"
                        @update:model-value="setOtherFormation(idx, $event)"
                      />
                      <UButton
                        type="button"
                        color="neutral"
                        variant="ghost"
                        icon="i-lucide-trash-2"
                        :disabled="saving"
                        aria-label="Supprimer"
                        @click="removeOtherFormation(idx)"
                      />
                    </div>
                    <UButton
                      type="button"
                      variant="soft"
                      color="primary"
                      size="sm"
                      icon="i-lucide-plus"
                      :disabled="saving"
                      @click="addOtherFormation"
                    >
                      Ajouter une formation
                    </UButton>
                  </div>
                </UFormField>
              </template>
            </UCard>

            <!-- Lab / sous-compte : 4 champs (site + 3 réseaux), icônes colorées sans fond, placeholders courts -->
            <UCard v-if="(role === 'lab' || role === 'subaccount') && !newPreleveurMode" id="liens" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <div class="flex items-start gap-3">
                  <div>
                    <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Site web et réseaux</h2>
                    <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                      Affichés sur votre fiche publique
                    </p>
                  </div>
                </div>
              </template>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 w-full min-w-0">
                <UFormField label="Site internet" name="website_url" class="w-full min-w-0">
                  <UInput
                    v-model="publicProfileForm.website_url"
                    type="url"
                    icon="i-lucide-globe"
                    placeholder="URL du site"
                    :disabled="saving"
                    class="w-full"
                  />
                </UFormField>
                <UFormField label="Facebook" name="social_facebook" class="w-full min-w-0">
                  <UInput
                    :model-value="publicProfileForm.social_links?.facebook"
                    icon="i-simple-icons-facebook"
                    placeholder="URL de la page"
                    :disabled="saving"
                    class="w-full"
                    @update:model-value="setSocialLink('facebook', $event)"
                  />
                </UFormField>
                <UFormField label="LinkedIn" name="social_linkedin" class="w-full min-w-0">
                  <UInput
                    :model-value="publicProfileForm.social_links?.linkedin"
                    icon="i-simple-icons-linkedin"
                    placeholder="URL du profil"
                    :disabled="saving"
                    class="w-full"
                    @update:model-value="setSocialLink('linkedin', $event)"
                  />
                </UFormField>
                <UFormField label="Instagram" name="social_instagram" class="w-full min-w-0">
                  <UInput
                    :model-value="publicProfileForm.social_links?.instagram"
                    icon="i-simple-icons-instagram"
                    placeholder="URL du profil"
                    :disabled="saving"
                    class="w-full"
                    @update:model-value="setSocialLink('instagram', $event)"
                  />
                </UFormField>
              </div>
            </UCard>

            <!-- Lab / sous-compte : Horaires d'ouverture (fiche publique) -->
            <UCard v-if="(role === 'lab' || role === 'subaccount') && !newPreleveurMode" id="horaires" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <div class="flex items-start gap-3">
                  <div>
                    <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Horaires d'ouverture</h2>
                    <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                      Horaires affichés sur votre fiche publique
                    </p>
                  </div>
                </div>
              </template>
              <div class="space-y-3">
                <div
                  v-for="day in DAYS"
                  :key="day.key"
                  class="flex flex-wrap items-center gap-3"
                >
                  <span class="w-24 text-sm font-medium">{{ day.label }}</span>
                  <UInput
                    :model-value="publicProfileForm.opening_hours?.[day.key]?.start"
                    type="time"
                    placeholder="09:00"
                    class="w-28"
                    :disabled="saving"
                    @update:model-value="setOpeningHour(day.key, 'start', $event)"
                  />
                  <span class="text-gray-400">–</span>
                  <UInput
                    :model-value="publicProfileForm.opening_hours?.[day.key]?.end"
                    type="time"
                    placeholder="18:00"
                    class="w-28"
                    :disabled="saving"
                    @update:model-value="setOpeningHour(day.key, 'end', $event)"
                  />
                </div>
              </div>
            </UCard>

            <!-- Types de soins (nurse, lab, sous-compte) -->
            <UCard v-if="isNurse || isDisplayedProfileLab || isSubaccount" id="soins" class="scroll-mt-20 overflow-hidden">
          <template #header>
            <div class="flex items-start gap-3">
              <div>
                <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Types de soins acceptés</h2>
                <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                  {{ editingUserId ? 'Types de soins acceptés par ce compte' : 'Activez ou désactivez les types de soins que vous acceptez' }}
                </p>
              </div>
            </div>
          </template>

          <div v-if="loadingCategories" class="text-center py-12">
            <UIcon name="i-lucide-loader-2" class="w-8 h-8 animate-spin mx-auto text-primary-500" />
            <p class="text-sm text-gray-500 mt-3">Chargement des catégories...</p>
          </div>

          <UEmpty
            v-else-if="categoryPreferences.length === 0"
            icon="i-lucide-alert-circle"
            title="Aucune catégorie disponible"
            description="Aucune catégorie de soins n'est actuellement disponible."
            variant="naked"
          />

          <div v-else>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <button
              v-for="pref in categoryPreferences"
              :key="pref.category_id"
              type="button"
              :disabled="updatingCategories.has(pref.category_id)"
              :class="[
                'group relative flex items-center gap-4 p-4 rounded-2xl border text-left transition-all duration-200',
                pref.is_enabled
                  ? 'bg-white dark:bg-gray-900 border-ink dark:border-white'
                  : 'bg-white dark:bg-gray-900 border-line dark:border-gray-700 hover:border-ink-faint dark:hover:border-gray-600'
              ]"
              @click="updateCategoryPreference(pref.category_id, !pref.is_enabled)"
            >
              <div
                :class="[
                  'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl transition-colors',
                  pref.is_enabled
                    ? 'bg-mist dark:bg-gray-800 text-ink dark:text-white'
                    : 'bg-mist dark:bg-gray-800 text-ink-faint dark:text-gray-500'
                ]"
              >
                <CareCategoryVisual
                  :image-src="resolveCareCategoryImageSrc(pref.image_url ?? null, config.public.apiBase, pref)"
                  :icon-name="resolveCareIconFromCategory(pref)"
                  img-class="h-10 w-10 object-contain"
                  icon-class="h-6 w-6"
                />
              </div>
              <div class="min-w-0 flex-1">
                <h3 class="font-display text-[15px] font-bold text-ink dark:text-white line-clamp-1">
                  {{ pref.name }}
                </h3>
                <p v-if="pref.description" class="mt-0.5 line-clamp-2 text-[13px] text-ink-soft dark:text-gray-400">
                  {{ pref.description }}
                </p>
              </div>
              <USwitch
                :model-value="pref.is_enabled"
                @update:model-value="updateCategoryPreference(pref.category_id, $event)"
                @click.stop
                :loading="updatingCategories.has(pref.category_id)"
                :disabled="updatingCategories.has(pref.category_id)"
                size="md"
                class="flex-shrink-0"
              />
            </button>
            </div>
          </div>
            </UCard>

            <!-- Historique RDV (lab, subaccount, nurse, préleveur ; pas patient) -->
            <UCard v-if="hasAppointmentsSection" id="historique" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <CardHeader
                  icon="i-lucide-calendar-days"
                  title="Historique des rendez-vous"
                  description="Les rendez-vous confiés à ce profil ou pris par lui."
                />
              </template>
              <div class="px-4 pb-4">
                <div v-if="loadingAppointments" class="flex justify-center py-6">
                  <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-primary" />
                </div>
                <UAlert v-else-if="appointmentsLoadError" title="Historique indisponible" :description="appointmentsLoadError" color="error" :actions="[{ label: 'Réessayer', onClick: loadProfileAppointments }]" />
                <div v-else-if="profileAppointments.length === 0" class="py-5 text-center text-sm text-muted">
                  Aucun rendez-vous
                </div>
                <ul v-else class="divide-y divide-default/40">
                  <li
                    v-for="apt in profileAppointments"
                    :key="apt.id"
                    class="group flex items-center gap-2 py-2.5 first:pt-0"
                  >
                    <NuxtLink
                      :to="`${appointmentDetailBasePath}/${apt.id}`"
                      class="min-w-0 flex-1 rounded-md outline-none ring-primary/50 focus-visible:ring-2"
                    >
                      <p class="text-sm font-medium text-foreground truncate group-hover:text-primary">
                        {{ apt.type === 'blood_test' ? 'Prélèvement' : apt.category_name || 'Soins' }}
                      </p>
                      <p class="text-xs text-muted truncate">
                        {{ formatAppointmentDateShort(apt.scheduled_at) }} · {{ getCreneauHoraireLabel(apt) }}
                      </p>
                    </NuxtLink>
                    <UBadge
                      v-if="apt.status"
                      :color="getAppointmentStatusColor(apt.status)"
                      variant="subtle"
                      size="xs"
                      class="shrink-0"
                    >
                      {{ getAppointmentStatusLabel(apt.status) }}
                    </UBadge>
                    <UButton
                      size="xs"
                      variant="ghost"
                      color="neutral"
                      icon="i-lucide-chevron-right"
                      :to="`${appointmentDetailBasePath}/${apt.id}`"
                      aria-label="Voir le rendez-vous"
                      class="shrink-0 -mr-1"
                    />
                  </li>
                </ul>
                <div v-if="profileAppointments.length > 0" class="pt-3 mt-1 border-t border-default/40">
                  <NuxtLink
                    :to="appointmentListPath"
                    class="flex items-center justify-center gap-1.5 text-sm text-primary hover:underline"
                  >
                    <UIcon name="i-lucide-list" class="h-4 w-4" />
                    Voir tous les rendez-vous
                  </NuxtLink>
                </div>
              </div>
            </UCard>

            <!-- Section Paramètres (en bas de la colonne gauche) -->
            <UCard v-if="hasSettingsCard" id="parametres" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <div class="flex items-start gap-2">
                  <div>
                    <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Paramètres</h2>
                    <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
                      Visibilité et rendez-vous
                    </p>
                  </div>
                </div>
              </template>
              <div class="space-y-4">
                <!-- Toggle Profil public -->
                <div class="rounded-xl border border-line p-3 dark:border-gray-700">
                  <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-ink dark:text-white">Profil public</span>
                      </div>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">{{ publicProfileForm.is_public_profile_enabled ? 'Votre fiche est visible sur Cary.' : 'Votre fiche n’est pas visible publiquement.' }}</p>
                    <p v-if="publicProfileForm.public_slug" class="mt-0.5 truncate text-[13px] text-ink-faint">{{ publicProfileSlugPrefix }}{{ publicProfileForm.public_slug }}</p>
                    </div>
                    <USwitch :model-value="publicProfileForm.is_public_profile_enabled" aria-label="Profil public" class="shrink-0" :disabled="savingPublicProfile" @update:model-value="onPublicProfileToggle($event)" />
                  </div>
                </div>

                <!-- Toggle Je prends des rendez-vous -->
                <div v-if="isNurse || isSubaccount || (isDisplayedProfileLab && !newPreleveurMode)" class="rounded-xl border border-line p-3 dark:border-gray-700">
                  <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-ink dark:text-white">{{ editingUserId ? 'Prend des rendez-vous' : 'Je prends des rendez-vous' }}</span>
                      </div>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">{{ isAcceptingAppointments ? 'Demandes de créneaux acceptées.' : "Pas de nouveaux RDV." }}</p>
                    </div>
                    <USwitch :model-value="isAcceptingAppointments" class="shrink-0" :disabled="savingAccepting" @update:model-value="onAcceptingToggle($event)" />
                  </div>
                </div>

                <!-- Toggle RDV le samedi (lab, subaccount) - même design que les autres -->
                <div v-if="(isDisplayedProfileLab || isSubaccount) && !newPreleveurMode" class="rounded-xl border border-line p-3 dark:border-gray-700">
                  <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-ink dark:text-white">RDV le samedi</span>
                      </div>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Les patients pourront choisir un samedi depuis votre fiche ou les demandes envoyées à tous les labs.</p>
                    </div>
                    <USwitch v-model="acceptRdvSaturday" class="shrink-0" />
                  </div>
                </div>

                <!-- Toggle RDV le dimanche (lab, subaccount) - même design que les autres -->
                <div v-if="(isDisplayedProfileLab || isSubaccount) && !newPreleveurMode" class="rounded-xl border border-line p-3 dark:border-gray-700">
                  <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-ink dark:text-white">RDV le dimanche</span>
                      </div>
                      <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Les patients pourront choisir un dimanche depuis votre fiche ou les demandes envoyées à tous les labs.</p>
                    </div>
                    <USwitch v-model="acceptRdvSunday" class="shrink-0" />
                  </div>
                </div>

                <!-- Commandes pharmacie (compte officine) -->
                <template v-if="isPharmacyOwnProfile">
                  <div class="rounded-xl border border-line p-3 dark:border-gray-700">
                    <div class="flex items-center justify-between gap-3">
                      <div class="min-w-0 flex-1">
                        <span class="text-sm font-semibold text-ink dark:text-white">Click &amp; collect</span>
                        <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Retrait en officine</p>
                      </div>
                      <USwitch v-model="pharmacyAcceptsClickCollect" class="shrink-0" />
                    </div>
                  </div>
                  <div v-if="pharmacyAcceptsClickCollect" class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                    <p class="mb-2 text-sm font-medium">Jours de retrait</p>
                    <div class="flex flex-wrap gap-2">
                      <UButton
                        v-for="day in pharmacyWeekDays"
                        :key="`collect-${day.value}`"
                        size="xs"
                        :variant="pharmacyClickCollectDays.includes(day.value) ? 'solid' : 'outline'"
                        @click="togglePharmacyDay(pharmacyClickCollectDays, day.value)"
                      >{{ day.label }}</UButton>
                    </div>
                  </div>
                  <div class="rounded-xl border border-line p-3 dark:border-gray-700">
                    <div class="flex items-center justify-between gap-3">
                      <div class="min-w-0 flex-1">
                        <span class="text-sm font-semibold text-ink dark:text-white">Livraison à domicile</span>
                        <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Livraison au patient</p>
                      </div>
                      <USwitch v-model="pharmacyAcceptsHomeDelivery" class="shrink-0" />
                    </div>
                  </div>
                  <div v-if="pharmacyAcceptsHomeDelivery" class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                    <p class="mb-2 text-sm font-medium">Jours de livraison</p>
                    <div class="flex flex-wrap gap-2">
                      <UButton
                        v-for="day in pharmacyWeekDays"
                        :key="`delivery-${day.value}`"
                        size="xs"
                        :variant="pharmacyHomeDeliveryDays.includes(day.value) ? 'solid' : 'outline'"
                        @click="togglePharmacyDay(pharmacyHomeDeliveryDays, day.value)"
                      >{{ day.label }}</UButton>
                    </div>
                  </div>
                  <div class="rounded-xl border border-line p-3 dark:border-gray-700">
                    <div class="flex items-center justify-between gap-3">
                      <div class="min-w-0 flex-1">
                        <span class="text-sm font-semibold text-ink dark:text-white">Recevoir des commandes</span>
                        <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Désactivez pour mettre en pause</p>
                      </div>
                      <USwitch :model-value="!pharmacyOrdersPaused" class="shrink-0" @update:model-value="pharmacyOrdersPaused = !$event" />
                    </div>
                  </div>
                </template>

                <!-- Délai minimum (lab, subaccount) -->
                <div v-if="(isDisplayedProfileLab || isSubaccount) && !newPreleveurMode" class="rounded-xl border border-line p-3 dark:border-gray-700">
                  <p class="text-sm font-semibold text-ink dark:text-white">Délai minimum de réservation</p>
                  <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">Date min. pour votre fiche et pour les demandes « à tous ».</p>
                  <div class="flex flex-wrap gap-1.5 mt-2">
                    <button
                      v-for="opt in MIN_LEAD_TIME_OPTIONS"
                      :key="opt.value"
                      type="button"
                      :class="['flex min-h-9 items-center gap-1.5 rounded-full border px-3 py-1.5 font-display text-xs font-semibold transition-colors', minBookingLeadTimeHours === opt.value ? 'border-ink bg-ink text-white dark:border-white dark:bg-white dark:text-ink' : 'border-line bg-white text-ink-soft hover:border-ink-faint hover:text-ink dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400']"
                      @click="minBookingLeadTimeHours = opt.value"
                    >
                      <UIcon v-if="minBookingLeadTimeHours === opt.value" name="i-lucide-check" class="w-3.5 h-3.5 shrink-0" />
                      <span>{{ opt.label }}</span>
                    </button>
                  </div>
                </div>
              </div>
            </UCard>

            <!-- Pro (propre profil) : bouton Enregistrer en bas de la colonne unique -->
            <div v-if="isProOwnProfile" class="pt-4 w-full flex justify-end">
              <UButton
                size="xl"
                color="primary"
                icon="i-lucide-save"
                :loading="saving"
                class="font-medium text-base py-4 rounded-xl min-w-[200px]"
                @click="() => { void saveAll() }"
              >
                Enregistrer mon profil
              </UButton>
            </div>
          </div>

          <!-- Colonne droite (35%) : documents patient (pro ou patient), modération (admin), photo, carte, bouton Enregistrer (masquée pour pro propre) -->
          <div
            v-if="!isProOwnProfile"
            class="order-3 flex min-w-0 flex-col space-y-6 overflow-hidden lg:order-3 lg:sticky lg:top-6 lg:space-y-6"
          >
            <!-- Patient (propre profil) : documents médicaux en colonne droite -->
            <ProfileDocuments
              v-if="isPatient && !editingUserId"
              :documents="documents"
              :is-loading="loadingDocuments"
              :uploading-type="uploadingDocument"
              :downloading-document-id="downloadingDocumentId"
              :error="documentError"
              :load-error="documentsLoadError"
              @retry="loadDocuments"
              @upload="handleDocumentUpload"
              @download="(id, fileName) => downloadDocument(id, fileName)"
              @update:error="documentError = $event"
            />
            <!-- Staff / admin édition patient : documents médicaux + bouton Enregistrer en dessous -->
            <template v-if="isProEditingPatient || (isAdmin && editingUserId && role === 'patient')">
              <PatientFileSharePanel
                v-if="isProEditingPatient && showStaffCareTeamPanels"
                :patient-id="effectiveUserId"
                :shares="patientShare"
                @changed="onShareChanged"
              />
              <PatientPhonesPanel
                v-if="showStaffPatientClinicalFile"
                :patient-id="effectiveUserId"
                :editable="canEditPatientPhones"
              />
              <ProfileDocuments
                :read-only="pharmacyUiFlags?.is_pharmacy_account === true || shareRestricted"
                :documents="documents"
                :is-loading="loadingDocuments"
                :uploading-type="uploadingDocument"
                :downloading-document-id="downloadingDocumentId"
                :error="documentError"
              :load-error="documentsLoadError"
              @retry="loadDocuments"
                @upload="handleDocumentUpload"
                @download="(id, fileName) => downloadDocument(id, fileName)"
                @update:error="documentError = $event"
              />
              <PatientPrescriptionsSection
                v-if="showStaffCareTeamPanels"
                :patient-id="effectiveUserId"
                :role-base="staffPrescriptionsRoleBase"
                :prescription-kind="staffPrescriptionKind"
              />
              <PatientHealthRecordPanel
                v-if="showStaffPatientHealthRecord"
                :patient-id="effectiveUserId"
                :editable="showStaffPatientHealthRecord"
                :clinical-vitals="showStaffClinicalVitals"
              />
              <PatientTransmissionsPanel v-if="showStaffCareTeamPanels" :patient-id="effectiveUserId" />
              <div
                v-if="isProEditingPatient && isEditingRelativeProfile"
                class="rounded-xl border border-default bg-elevated/40 p-4"
              >
                <UCheckbox
                  v-model="relativeEditBookingConsent"
                  :disabled="saving"
                  :label="STAFF_PATIENT_BOOKING_CONSENT_LABEL"
                  :ui="{ label: 'text-sm font-medium leading-snug text-default' }"
                />
              </div>
              <p v-if="shareRestricted" class="text-sm text-ink-soft">
                Fiche partagée : seul le soignant qui suit ce patient peut la modifier.
              </p>
              <div v-else class="pt-2 w-full shrink-0">
                <UButton
                  size="xl"
                  color="primary"
                  icon="i-lucide-save"
                  :loading="saving"
                  :disabled="isProEditingPatient && isEditingRelativeProfile && !relativeEditBookingConsent"
                  class="w-full justify-center font-medium text-base py-4 rounded-xl"
                  @click="() => { void saveAll() }"
                >
                  Enregistrer
                </UButton>
              </div>
            </template>
            <template v-else>
            <!-- Admin : compte et modération (la suppression est dans le menu ⋯ de l'en-tête) -->
            <AdminAccountCard
              v-if="isAdmin && editingUserId"
              id="compte"
              class="scroll-mt-20"
              :status="adminAccountStatus"
              :created-at="adminEditedUser?.created_at ?? null"
              :last-incident-at="adminEditedUser?.last_incident_at ?? null"
              :incidents="adminIncidents"
              :incident-label="adminGetIncidentLabel"
              :banned="adminIsBanned"
              :loading="adminModerationLoading"
              @suspend="() => { void adminSuspendUser(7) }"
              @ban="() => { void adminBanUser() }"
              @unban="() => { void adminUnbanUser() }"
            >
              <div v-if="role === 'pro' || role === 'nurse'" class="border-t border-default px-5 py-4">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0 text-sm">
                    <p class="font-medium text-gray-900 dark:text-white">Génération d’ordonnances</p>
                    <p class="mt-0.5 text-[13px] leading-relaxed text-gray-500">
                      Désactivée, le compte ne peut plus rédiger d’ordonnances.
                    </p>
                  </div>
                  <USwitch
                    :model-value="adminEditedUser?.prescription_generation_enabled !== false"
                    :loading="adminPrescriptionToggleLoading"
                    aria-label="Génération d’ordonnances"
                    @update:model-value="adminTogglePrescriptionGeneration"
                  />
                </div>
              </div>
            </AdminAccountCard>

            <!-- Photo (+ couverture pour nurse/subaccount ; préleveur : photo uniquement) -->
            <UCard v-if="hasProfilePhotoCard" id="photo" class="scroll-mt-20 overflow-hidden">
              <template #header>
                <CardHeader
                  icon="i-lucide-image"
                  :title="'Photo de profil'"
                  :description="
                    isPatient
                      ? 'Photo affichée sur votre compte.'
                      : isPreleveur
                        ? (editingUserId ? 'Photo du compte.' : 'Votre photo, visible par les patients.')
                        : (editingUserId ? 'Photo et couverture de la fiche publique.' : 'Photo et image de couverture de votre fiche publique.')
                  "
                />
              </template>
              <ProfileImagesBlock
                v-model:profile-image="publicProfileForm.profile_image_url"
                v-model:cover-image="publicProfileForm.cover_image_url"
                :profile-label="isSubaccount ? 'Logo' : 'Photo de profil'"
                :profile-icon="isSubaccount ? 'i-lucide-building-2' : 'i-lucide-user'"
                :show-cover="!isPreleveur && !isPatient"
              />
            </UCard>

            <PrescriptionSignatureProfileBlock
              id="signature"
              class="scroll-mt-20"
              v-if="canManagePrescriptionSignature && user?.id"
              :user-id="user.id"
              :signature-png="prescriptionSignaturePng"
              show
              @saved="() => loadProfile()"
            />

            <!-- Zone de couverture : voir colonne principale (ProfileCoverageZonePanel) -->

            <!-- Bouton Enregistrer mon profil (en bas de la colonne droite, pleine largeur) ; admin : dans l'en-tête -->
            <div v-if="!isAdminUserView" class="pt-2 w-full flex-shrink-0">
              <UButton
                size="xl"
                color="primary"
                icon="i-lucide-save"
                :loading="saving"
                class="w-full justify-center font-medium text-base py-4 rounded-xl"
                :on-click="() => { void saveAll() }"
              >
                Enregistrer mon profil
              </UButton>
            </div>
            </template>
          </div>
        </div>
      </template>

        </div>
      </ClientOnly>
    </AppPageShell>
  </NuxtLayout>
  </ClientOnly>
</template>

<script setup lang="ts">
import { resolveCareCategoryImageSrc, resolveCareIconFromCategory } from "~/utils/care-icons";
import type { ProfilePersonalInfo } from '#components';
import { nextTick } from 'vue'
import { splitProfessionalId, validateProfessionalId, isProIpaEmploi } from '@oneandlab/shared-types'
import { coverageZoneSaveErrorMessage } from '@oneandlab/shared-api'
import { apiErrorMessage, apiFetch } from '~/utils/api'
import type { PatientFileShares } from '@oneandlab/shared-constants'
import type { RecordTab } from '~/utils/patient-record'
import {
  STAFF_PATIENT_BOOKING_CONSENT_LABEL,
} from '~/constants/staff-patient-booking-consent'

definePageMeta({
  layout: false,
  middleware: ['auth'],
})

useHead({ title: 'Mon profil – Cary' })

const route = useRoute()
const { user, fetchCurrentUser } = useAuth()
const { uiFlags: pharmacyUiFlags } = usePharmacyModule()
const toast = useAppToast()

// Lab édite le profil d'un préleveur : ?userId=xxx
const editingUserId = ref<string | null>(null)
/** Proche bénéficiaire (staff) : ?relativeId=xxx avec userId = titulaire du compte */
const editingRelativeId = ref<string | null>(null)
const editingRelativeRelationship = ref<string | null>(null)
const editedUserRole = ref<string | null>(null)
// Lab crée un préleveur : ?newPreleveur=1 → formulaire vierge, sauvegarde = POST /lab/preleveurs
const newPreleveurMode = ref(false)
const labSubaccountsForPreleveur = ref<any[]>([])
const preleveurLabId = ref('')
// Pro crée un patient : ?newPatient=1 → formulaire vierge, sauvegarde = POST /patients
const newPatientMode = ref(false)
const createdPatientId = ref<string | null>(null)
const newPatientBookingConsent = ref(false)
/** Proche sans dossier propre (ancien lien) : le PUT staff exige le consentement du patient. */
const relativeEditBookingConsent = ref(false)
/** Rôles staff avec une liste « Mes patients » (création et fiche patient). */
const staffManagesPatients = computed(() =>
  ['pro', 'nurse', 'lab', 'subaccount', 'preleveur'].includes(user.value?.role ?? ''),
)
const patientsListPath = computed(() => {
  const r = user.value?.role
  if (r === 'nurse') return '/nurse/patients'
  if (r === 'pro') return '/pro/patients'
  if (r === 'lab') return '/lab/patients'
  if (r === 'subaccount') return '/subaccount/patients'
  if (r === 'preleveur') return '/preleveur/patients'
  return '/pro/patients'
})
const effectiveUserId = computed(() => editingUserId.value || user.value?.id || '')
const effectiveRole = computed(() => {
  if (newPreleveurMode.value) return 'preleveur'
  if (newPatientMode.value) return 'patient'
  return (editingUserId.value ? editedUserRole.value : user.value?.role) ?? ''
})
const proCanSubmitCreatePatient = computed(() => {
  const f = profileForm.value
  const base = !!(f.first_name?.trim() && f.last_name?.trim() && f.phone?.trim())
  if (!base) return false
  if (staffManagesPatients.value) return newPatientBookingConsent.value
  return !!(f.email?.trim() && newPatientBookingConsent.value)
})
const isEditingRelativeProfile = computed(
  () =>
    !!editingRelativeId.value &&
    !!editingUserId.value &&
    staffManagesPatients.value,
)
const profilePageTitle = computed(() => {
  if (newPatientMode.value) return 'Créer un patient'
  if (newPreleveurMode.value) return 'Créer un préleveur'
  if (isEditingRelativeProfile.value) return 'Profil du proche'
  if (editingUserId.value && user.value?.role === 'super_admin') return 'Profil utilisateur'
  if (editingUserId.value && staffManagesPatients.value) return 'Profil du patient'
  if (editingUserId.value && effectiveRole.value === 'subaccount') return 'Profil du sous-compte'
  if (editingUserId.value) return 'Profil du préleveur'
  return 'Mon profil'
})
const profilePageDescription = computed(() => {
  if (newPatientMode.value) return 'Renseignez les informations du nouveau patient.'
  if (newPreleveurMode.value) return 'Renseignez les informations du nouveau préleveur.'
  if (isEditingRelativeProfile.value) {
    const rel = editingRelativeRelationship.value
    const relLabel = rel ? getRelativeRelationshipLabel(rel) : null
    return relLabel
      ? `Proche rattaché au titulaire du compte · lien : ${relLabel}.`
      : 'Proche rattaché au titulaire du compte patient.'
  }
  if (editingUserId.value && user.value?.role === 'super_admin') return 'Consultez et modifiez les informations de cet utilisateur.'
  if (editingUserId.value && staffManagesPatients.value) return 'Consultez et modifiez les informations de ce patient.'
  if (editingUserId.value && effectiveRole.value === 'subaccount') return 'Consultez et modifiez les informations de ce sous-compte.'
  if (editingUserId.value) return 'Consultez et modifiez les informations de ce préleveur.'
  return 'Consultez et modifiez vos informations personnelles.'
})

function getRelativeRelationshipLabel(r: string) {
  const map: Record<string, string> = {
    child: 'Enfant',
    parent: 'Parent',
    spouse: 'Conjoint(e)',
    sibling: 'Frère/Sœur',
    grandparent: 'Grand-parent',
    grandchild: 'Petit-enfant',
    other: 'Autre',
  }
  return map[r] || r
}

function syncEditingRelativeIdFromRoute() {
  const raw = route.query.relativeId
  const rid = typeof raw === 'string' ? raw.trim() : Array.isArray(raw) ? String(raw[0] ?? '').trim() : ''
  editingRelativeId.value = rid || null
  relativeEditBookingConsent.value = false
  if (!rid) editingRelativeRelationship.value = null
}

// Synchroniser la photo de profil avec l'avatar du header (layout dashboard)
const profileImageForHeader = useState<string | null>('profileImageForHeader', () => null)

const personalInfoRef = ref<InstanceType<typeof ProfilePersonalInfo> | null>(null)

// -- Helpers rôle (effective = rôle du profil affiché, ex. préleveur quand lab édite un préleveur) --
const role = computed(() => effectiveRole.value)
const isPatient = computed(() => role.value === 'patient')
const isNurse = computed(() => role.value === 'nurse')
const isLab = computed(() => user.value?.role === 'lab')
const isSubaccount = computed(() => role.value === 'subaccount')
const isAdmin = computed(() => user.value?.role === 'super_admin')
const isPreleveur = computed(() => role.value === 'preleveur')

const preleveurLabSelectItems = computed(() => {
  const items: { value: string; label: string }[] = []
  const myId = user.value?.id ?? ''
  if (!myId) return items
  items.push({ value: myId, label: 'Laboratoire (moi)' })
  for (const s of labSubaccountsForPreleveur.value) {
    const id = s?.id ?? s?.user_id ?? ''
    if (!id) continue
    const name = (s.company_name && String(s.company_name).trim()) || [s.first_name, s.last_name].filter(Boolean).join(' ').trim() || s.email || id
    items.push({ value: String(id), label: `Sous-compte : ${name}` })
  }
  return items
})

const showPreleveurLabSelector = computed(() => {
  return user.value?.role === 'lab' && ((newPreleveurMode.value || (editingUserId.value && role.value === 'preleveur')))
})

// Admin édite un préleveur : modifier le laboratoire assigné (comme le lab avec ses préleveurs)
const adminPreleveurLabId = ref('')
const adminLabs = ref<any[]>([])
const showAdminPreleveurLabSelector = computed(() => isAdmin.value && !!editingUserId.value && role.value === 'preleveur')
const adminPreleveurLabSelectItems = computed(() =>
  adminLabs.value.map((l: any) => ({
    value: l.id,
    label: (l.company_name && String(l.company_name).trim()) || `${l.first_name || ''} ${l.last_name || ''}`.trim() || l.email || l.id,
  }))
)
const adminPreleveurLabLabel = computed(() => {
  if (!adminPreleveurLabId.value) return ''
  const lab = adminLabs.value.find((l: any) => l.id === adminPreleveurLabId.value)
  return lab ? (lab.company_name && String(lab.company_name).trim()) || lab.email || lab.id : ''
})

async function loadAdminCreateDependencies() {
  try {
    const [labRes, subRes] = await Promise.all([
      apiFetch('/users?role=lab&limit=500', { method: 'GET' }),
      apiFetch('/users?role=subaccount&limit=500', { method: 'GET' }),
    ])
    adminLabs.value = [
      ...(labRes?.success && Array.isArray(labRes.data) ? labRes.data : []),
      ...(subRes?.success && Array.isArray(subRes.data) ? subRes.data : []),
    ]
  } catch (_e) {
    adminLabs.value = []
  }
}

// Admin modération (voir/éditer un utilisateur)
const adminEditedUser = ref<any>(null)
const adminIncidents = ref<any[]>([])
const adminModerationLoading = ref(false)
const adminPrescriptionToggleLoading = ref(false)
const formatDateShort = (date: string) => new Date(date).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
const adminIsSuspended = (u: any) => u?.banned_until && new Date(u.banned_until) > new Date() && new Date(u.banned_until) < new Date('9999-12-31')
const adminGetIncidentLabel = (action: string) => {
  const labels: Record<string, string> = {
    incident: 'Incident enregistré',
    suspend_user: 'Utilisateur suspendu',
    ban_user: 'Utilisateur banni',
    unban_user: 'Utilisateur débanni',
  }
  return labels[action] || action
}
const adminTogglePrescriptionGeneration = async (enabled: boolean) => {
  if (!editingUserId.value || (role.value !== 'pro' && role.value !== 'nurse')) return
  adminPrescriptionToggleLoading.value = true
  try {
    const res = await apiFetch(`/users/${editingUserId.value}`, {
      method: 'PUT',
      body: { prescription_generation_enabled: enabled },
    })
    if (res?.success) {
      if (adminEditedUser.value) {
        adminEditedUser.value.prescription_generation_enabled = enabled
      }
      toast.add({
        title: enabled ? 'Ordonnances activées' : 'Ordonnances désactivées',
        color: 'green',
      })
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error, color: 'red' })
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message, color: 'red' })
  } finally {
    adminPrescriptionToggleLoading.value = false
  }
}
const adminSuspendUser = async (days: number) => {
  if (!editingUserId.value || !confirm(`Suspendre cet utilisateur pendant ${days} jours ?`)) return
  adminModerationLoading.value = true
  try {
    const res = await apiFetch(`/users/${editingUserId.value}/sanctions`, {
      method: 'PUT',
      body: { action: 'suspend', days, reason: 'Suspension administrative' },
    })
    if (res?.success) {
      toast.add({ title: 'Utilisateur suspendu', color: 'green' })
      await loadProfile()
      const incRes = await apiFetch(`/users/${editingUserId.value}/incidents`, { method: 'GET' })
      adminIncidents.value = incRes?.success && incRes?.data?.incidents ? incRes.data.incidents : []
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error, color: 'red' })
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message, color: 'red' })
  } finally {
    adminModerationLoading.value = false
  }
}
const adminBanUser = async () => {
  if (!editingUserId.value || !confirm('Bannir définitivement cet utilisateur ?')) return
  adminModerationLoading.value = true
  try {
    const res = await apiFetch(`/users/${editingUserId.value}/sanctions`, {
      method: 'PUT',
      body: { action: 'ban', reason: 'Bannissement définitif' },
    })
    if (res?.success) {
      toast.add({ title: 'Utilisateur banni', color: 'green' })
      await loadProfile()
      const incRes = await apiFetch(`/users/${editingUserId.value}/incidents`, { method: 'GET' })
      adminIncidents.value = incRes?.success && incRes?.data?.incidents ? incRes.data.incidents : []
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error, color: 'red' })
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message, color: 'red' })
  } finally {
    adminModerationLoading.value = false
  }
}
const adminUnbanUser = async () => {
  if (!editingUserId.value || !confirm('Débannir cet utilisateur ?')) return
  adminModerationLoading.value = true
  try {
    const res = await apiFetch(`/users/${editingUserId.value}/sanctions`, {
      method: 'PUT',
      body: { action: 'unban' },
    })
    if (res?.success) {
      toast.add({ title: 'Utilisateur débanni', color: 'green' })
      await loadProfile()
      const incRes = await apiFetch(`/users/${editingUserId.value}/incidents`, { method: 'GET' })
      adminIncidents.value = incRes?.success && incRes?.data?.incidents ? incRes.data.incidents : []
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error, color: 'red' })
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message, color: 'red' })
  } finally {
    adminModerationLoading.value = false
  }
}
const adminDeleteUser = async () => {
  if (!editingUserId.value || !confirm('Supprimer définitivement cet utilisateur ? Cette action est irréversible.')) return
  adminModerationLoading.value = true
  try {
    const res = await apiFetch(`/users/${editingUserId.value}`, { method: 'DELETE' })
    if (res?.success) {
      toast.add({ title: 'Utilisateur supprimé', color: 'green' })
      await navigateTo('/admin/users')
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error ?? 'Impossible de supprimer.', color: 'red' })
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: (e as Error)?.message ?? 'Erreur réseau', color: 'red' })
  } finally {
    adminModerationLoading.value = false
  }
}

/** Rôle du profil affiché (pour afficher les bonnes sections quand admin consulte un autre user) */
const isDisplayedProfileLab = computed(() => role.value === 'lab')
const hasCoverageZone = computed(
  () => isNurse.value || isSubaccount.value || isDisplayedProfileLab.value
)
const hasPublicProfile = computed(
  () => isNurse.value || isSubaccount.value || isDisplayedProfileLab.value || isProOwnProfile.value,
)
/** Section Paramètres (profil public + disponibilité) : nurse, subaccount, lab */
const hasSettingsCard = computed(
  () => hasPublicProfile.value || isDisplayedProfileLab.value || isProOwnProfile.value,
)
/** Photo (préleveur) ; photo + couverture (nurse, subaccount, lab) */
const hasProfilePhotoCard = computed(
  () =>
    hasPublicProfile.value ||
    isPreleveur.value ||
    isDisplayedProfileLab.value ||
    (isPatient.value && !editingUserId.value && !newPatientMode.value)
)
/** Profil pro uniquement : propre compte → une colonne + bouton en bas (pas les infirmiers : eux ont photo, couverture, zone sur la droite). */
const isProOwnProfile = computed(
  () => user.value?.role === 'pro' && !editingUserId.value && !newPatientMode.value
)
/** Droit calculé par le serveur (`GET /pharmacy-module/config`, emplois receveurs configurés). */
const isPharmacyOwnProfile = computed(
  () => isProOwnProfile.value && pharmacyUiFlags.value?.is_pharmacy_account === true
)
const pharmacyAcceptsClickCollect = ref(true)
const pharmacyAcceptsHomeDelivery = ref(true)
const pharmacyOrdersPaused = ref(false)
const pharmacyClickCollectDays = ref<number[]>([1, 2, 3, 4, 5, 6])
const pharmacyHomeDeliveryDays = ref<number[]>([1, 2, 3, 4, 5, 6])
const pharmacyWeekDays = [
  { value: 1, label: 'Lun' }, { value: 2, label: 'Mar' }, { value: 3, label: 'Mer' },
  { value: 4, label: 'Jeu' }, { value: 5, label: 'Ven' }, { value: 6, label: 'Sam' },
  { value: 7, label: 'Dim' },
]

function togglePharmacyDay(days: number[], day: number) {
  const index = days.indexOf(day)
  if (index >= 0) days.splice(index, 1)
  else days.push(day)
  days.sort((a, b) => a - b)
}

function isDisabledApiFlag(value: unknown): boolean {
  return value === false || value === 0 || value === '0'
}

function isEnabledApiFlag(value: unknown): boolean {
  return value === true || value === 1 || value === '1'
}

const canManagePrescriptionSignature = computed(
  () =>
    (isProOwnProfile.value ||
      (isNurse.value && !editingUserId.value && !newPatientMode.value)) &&
    !newPreleveurMode.value
)
/** Pro/Nurse en édition d'un patient : documents à droite, bouton Enregistrer en dessous */
const isProEditingPatient = computed(
  () =>
    staffManagesPatients.value &&
    !!editingUserId.value &&
    role.value === 'patient'
)
const showPatientProfileHistory = computed(
  () =>
    !!editingUserId.value &&
    role.value === 'patient' &&
    ['super_admin', 'pro', 'nurse', 'lab', 'subaccount'].includes(user.value?.role ?? '')
)
/** Dossier clinique du titulaire : jamais affiché sur la fiche d'un proche (ses données iraient au titulaire). */
const showStaffPatientClinicalFile = computed(
  () => !!editingUserId.value && role.value === 'patient' && !editingRelativeId.value
)
const showStaffCareTeamPanels = computed(
  () =>
    showStaffPatientClinicalFile.value &&
    (user.value?.role === 'pro' || user.value?.role === 'nurse') &&
    pharmacyUiFlags.value?.is_pharmacy_account !== true
)
/** Partages de la fiche entre professionnels (GET /users/{id}) ; destinataire = accès limité. */
const patientShare = ref<PatientFileShares | null>(null)
const shareRestricted = computed(() => patientShare.value?.restricted === true)
async function onShareChanged(action: 'decline' | 'revoke') {
  // Refus : le patient a quitté la liste du destinataire, retour à « Mes patients ».
  if (action === 'decline') {
    await navigateTo(patientsListPath.value)
    return
  }
  await loadProfile()
}
const showStaffPatientHealthRecord = computed(
  () =>
    showStaffPatientClinicalFile.value &&
    // Patient partagé par un confrère : pas de carnet de santé (refusé par le serveur).
    !shareRestricted.value &&
    ['pro', 'nurse', 'lab', 'subaccount', 'preleveur'].includes(user.value?.role ?? '') &&
    // Pharmacie : documents seulement, pas de carnet de santé (refusé par le serveur).
    pharmacyUiFlags.value?.is_pharmacy_account !== true
)
/** Autres numéros du patient : ajout / suppression par infirmier, pro et admin (comme le serveur), pas une pharmacie. */
const canEditPatientPhones = computed(
  () =>
    !shareRestricted.value &&
    ['nurse', 'pro', 'super_admin'].includes(user.value?.role ?? '') &&
    pharmacyUiFlags.value?.is_pharmacy_account !== true
)
/** Constantes médicales : saisie infirmier / pro uniquement */
const showStaffClinicalVitals = computed(
  () =>
    showStaffPatientHealthRecord.value &&
    (user.value?.role === 'pro' || user.value?.role === 'nurse')
)
/** Charge les documents profil patient (soi-même ou dossier staff). */
const shouldLoadPatientDossierDocuments = computed(
  () =>
    (isPatient.value && !newPatientMode.value && !editingUserId.value) ||
    isProEditingPatient.value ||
    (isAdmin.value && !!editingUserId.value && role.value === 'patient')
)
const staffPrescriptionsRoleBase = computed(() =>
  user.value?.role === 'nurse' ? '/nurse' : '/pro'
)
const staffPrescriptionKind = computed<'medical' | 'nursing'>(() =>
  user.value?.role === 'nurse' || user.value?.role === 'pro' ? 'nursing' : 'medical'
)
/** Grille du profil : 3 cols (historique | formulaire | panneau) quand historique patient, sinon 2 cols classiques */
const profilePatientLayoutGridClass = computed(() => {
  if (isProOwnProfile.value) return ''
  if (showPatientProfileHistory.value) {
    return 'lg:grid-cols-[minmax(17rem,20rem)_minmax(0,1fr)_minmax(17rem,20rem)] xl:grid-cols-[20rem_minmax(0,1fr)_20rem]'
  }
  return 'lg:grid-cols-[13fr_7fr]'
})
/** Historique RDV : visible uniquement quand l'admin consulte le profil d'un utilisateur (pas pour nurse/lab/etc sur leur propre profil) */
const hasAppointmentsSection = computed(
  () => isAdmin.value && !!editingUserId.value && role.value !== 'patient'
)
const profileAppointments = ref<any[]>([])
const loadingAppointments = ref(false)
const appointmentsLoadError = ref('')
let appointmentsRequest = 0
const documentsLoadError = ref('')
let documentsRequest = 0
const appointmentDetailBasePath = computed(() => {
  if (isAdmin.value) return '/admin/appointments'
  if (role.value === 'patient') return '/patient/appointments'
  if (role.value === 'lab') return '/lab/appointments'
  if (role.value === 'subaccount') return '/subaccount/appointments'
  if (role.value === 'nurse') return '/nurse/appointments'
  if (role.value === 'preleveur') return '/preleveur/appointments'
  if (role.value === 'pro') return '/pro/appointments'
  return '/admin/appointments'
})
const appointmentListPath = computed(() => {
  const base = isAdmin.value ? '/admin/appointments' : role.value === 'patient' ? '/patient/appointments' : role.value === 'lab' ? '/lab/appointments' : role.value === 'subaccount' ? '/subaccount/appointments' : role.value === 'nurse' ? '/nurse/appointments' : role.value === 'preleveur' ? '/preleveur/appointments' : role.value === 'pro' ? '/pro/appointments' : '/admin/appointments'
  if (isAdmin.value && editingUserId.value) return `${base}?user_id=${editingUserId.value}`
  return base
})
/** Date seule (comme AppointmentListPage) pour l’historique RDV */
function formatAppointmentDateOnly(dateStr: string) {
  if (!dateStr) return '—'
  try {
    const d = new Date(dateStr)
    return d.toLocaleDateString('fr-FR', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    })
  } catch {
    return dateStr
  }
}

/** Date courte pour la liste compacte (lun. 12 fév. 2026) */
function formatAppointmentDateShort(dateStr: string) {
  if (!dateStr) return '—'
  try {
    const d = new Date(dateStr)
    return d.toLocaleDateString('fr-FR', {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    })
  } catch {
    return dateStr
  }
}

/** Créneau horaire : form_data.availability (Toute la journée / 10h00 - 12h00) ou heure scheduled_at — comme AppointmentListPage */
function getCreneauHoraireLabel(apt: { form_data?: { availability?: unknown }; scheduled_at?: string }): string {
  const availability = apt.form_data?.availability
  if (availability != null) {
    try {
      const avail = typeof availability === 'string' ? JSON.parse(availability) : availability
      if (avail?.type === 'all_day') return 'Toute la journée'
      if (avail?.type === 'custom' && Array.isArray(avail?.range) && avail.range.length >= 2) {
        const start = Math.floor(Number(avail.range[0]))
        const end = Math.floor(Number(avail.range[1]))
        if (!Number.isNaN(start) && !Number.isNaN(end)) return `${start}h00 - ${end}h00`
      }
    } catch {
      // ignore
    }
  }
  if (apt.scheduled_at) {
    try {
      return new Date(apt.scheduled_at).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
    } catch {
      // ignore
    }
  }
  return 'Non précisé'
}
function getAppointmentStatusColor(status: string): 'error' | 'primary' | 'success' | 'info' | 'warning' | 'neutral' {
  const colors: Record<string, 'error' | 'primary' | 'success' | 'info' | 'warning' | 'neutral'> = {
    pending: 'warning',
    confirmed: 'info',
    planned: 'info',
    inProgress: 'primary',
    completed: 'success',
    canceled: 'error',
    cancelled: 'error',
    refused: 'error',
    expired: 'neutral',
  }
  return colors[status] || 'neutral'
}
function getAppointmentStatusLabel(status: string) {
  const labels: Record<string, string> = {
    pending: 'En attente',
    confirmed: 'Confirmé',
    planned: 'Planifié',
    inProgress: 'En cours',
    completed: 'Terminé',
    canceled: 'Annulé',
    cancelled: 'Annulé',
    refused: 'Refusé',
    expired: 'Expiré',
  }
  return labels[status] || status
}
const isAcceptingAppointments = ref(true)
/** Délai minimum en heures avant la date du RDV (lab/sub seulement). Valeurs : 0, 24, 48, 72. */
const minBookingLeadTimeHours = ref(48)
const MIN_LEAD_TIME_OPTIONS = [
  { value: 0, label: 'Aucun (même jour possible)' },
  { value: 24, label: '24 heures' },
  { value: 48, label: '48 heures' },
  { value: 72, label: '72 heures' },
]
const acceptRdvSaturday = ref(true)
const acceptRdvSunday = ref(true)

// -- État global --
const loading = ref(true)
const profileLoadError = ref('')
let profileRequest = 0
const saving = ref(false)

// -- Formulaire profil (objet par défaut partagé pour éviter undefined/null avec Nuxt/ClientOnly) --
function getDefaultProfileForm(): import('~/types/profile').ProfileForm {
  return {
    first_name: '',
    last_name: '',
    email: '',
    email_display: null,
    phone: '',
    name: '',
    rpps: '',
    siret: '',
    adeli: '',
    emploi: null,
    birth_date: null,
    nir: null,
    gender: null,
    address: null,
    address_complement: null,
  }
}
const profileForm = ref<import('~/types/profile').ProfileForm>(getDefaultProfileForm())
const prescriptionSignaturePng = ref<string | null>(null)
const initialForm = ref<import('~/types/profile').ProfileForm>({ ...profileForm.value })

// En Nuxt/ClientOnly, garantir que l'enfant reçoit toujours un objet (jamais undefined) pour éviter Object.assign(target, null) côté enfant
const profileFormSafe = computed(() => {
  const p = profileForm.value
  return p != null && typeof p === 'object' ? p : getDefaultProfileForm()
})

// -- Zone de couverture --
const coverageZone = ref<any>(null)
const coverageHalfSideKm = ref(20)
const coverageBounds = ref<{ min_lat: number; max_lat: number; min_lng: number; max_lng: number; vertices?: { lat: number; lng: number }[] } | null>(null)
const coverageVertices = ref<{ lat: number; lng: number }[] | null>(null)
const savingCoverage = ref(false)

// Limites d'abonnement (nurse: rayon + types de soins ; lab: préleveurs, sous-comptes)
const planLimits = ref<{ plan_slug?: string; max_radius_km?: number; max_care_types?: number | null; max_preleveurs?: number; max_subaccounts?: number } | null>(null)
const maxRadiusKm = computed(() => {
  if (!hasCoverageZone.value) return 100
  if (isNurse.value) return planLimits.value?.max_radius_km ?? 20
  return 100
})
const isNurseOnDiscovery = computed(() => isNurse.value && planLimits.value?.plan_slug === 'discovery')

// -- Profil public (nurse, subaccount) --
const publicProfileForm = ref({
  is_public_profile_enabled: false,
  public_slug: '',
  profile_image_url: '',
  cover_image_url: '',
  biography: '',
  website_url: '',
  opening_hours: null as Record<string, { start: string; end: string }> | null,
  social_links: null as { facebook?: string; linkedin?: string; instagram?: string } | null,
  years_experience: null as string | null,
  nurse_qualifications: [] as string[],
})
const YEARS_EXPERIENCE_OPTIONS = [
  { value: '1', label: '1 an' },
  { value: '3', label: '3 ans' },
  { value: '5', label: '5 ans' },
  { value: '10', label: '10 ans' },
  { value: '10_plus', label: 'Plus de 10 ans' },
]
const NURSE_QUALIFICATIONS = [
  { code: 'DEI', label: "Diplôme d'État d'Infirmier" },
  { code: 'DE_IADE', label: "Diplôme d'État d'Infirmier Anesthésiste (IADE)" },
  { code: 'DE_IBODE', label: "Diplôme d'État d'Infirmier de Bloc Opératoire (IBODE)" },
  { code: 'DE_PUERICULTURE', label: "Diplôme d'État de Puéricultrice / Puériculteur" },
  { code: 'DU_PLAIES', label: 'DU Plaies et cicatrisation' },
  { code: 'DIU_DOULEUR', label: 'DIU Prise en charge de la douleur' },
  { code: 'DIU_PALLIATIF', label: 'DIU Soins palliatifs et accompagnement' },
  { code: 'DU_DIU_CARDIO', label: 'DU / DIU Cardiologie' },
  { code: 'DU_PEDIATRIE', label: 'DU Pédiatrie' },
  { code: 'DU_DIABETO', label: 'DU Diabétologie' },
  { code: 'DU_PIED_DIABETIQUE', label: 'DU Pied diabétique' },
  { code: 'DU_PRELEVEMENTS', label: 'DU Prélèvements et analyses' },
  { code: 'DIU_PSYCHIATRIE', label: 'DIU Soins en psychiatrie' },
  { code: 'DU_GERIATRIE', label: 'DU Gériatrie' },
  { code: 'DU_URGENCES', label: 'DU Médecine d\'urgence' },
  { code: 'DU_REANIMATION', label: 'DU Réanimation et soins intensifs' },
  { code: 'DU_ADDICTO', label: 'DU / DIU Addictologie' },
  { code: 'DU_DIU_CANCERO', label: 'DU / DIU Cancérologie' },
  { code: 'DU_ETP', label: 'DU Éducation thérapeutique du patient' },
  { code: 'DU_NUTRITION', label: 'DU Nutrition clinique / Nutrition du sujet âgé' },
  { code: 'FORMATION_PRADO', label: 'Formation PRADO (suivi patients à domicile)' },
  { code: 'AUTRE', label: 'Autre formation' },
]
const otherFormationsList = ref<string[]>([])
const hasOtherQualificationChecked = computed(() => {
  const q = publicProfileForm.value.nurse_qualifications || []
  return q.includes('AUTRE') || otherFormationsList.value.some(Boolean)
})
function setSocialLink(platform: 'facebook' | 'linkedin' | 'instagram', value: string) {
  if (!publicProfileForm.value.social_links) publicProfileForm.value.social_links = { facebook: '', linkedin: '', instagram: '' }
  publicProfileForm.value.social_links[platform] = value
}
function setOpeningHour(dayKey: string, key: 'start' | 'end', value: string) {
  if (!publicProfileForm.value.opening_hours) publicProfileForm.value.opening_hours = Object.fromEntries(DAYS.map((d) => [d.key, { start: '', end: '' }]))
  if (!publicProfileForm.value.opening_hours[dayKey]) publicProfileForm.value.opening_hours[dayKey] = { start: '', end: '' }
  publicProfileForm.value.opening_hours[dayKey][key] = value
}
function toggleNurseQualification(code: string, checked: boolean) {
  const q = publicProfileForm.value.nurse_qualifications || []
  if (checked) {
    if (!q.includes(code)) publicProfileForm.value.nurse_qualifications = [...q, code]
    if (code === 'AUTRE' && otherFormationsList.value.length === 0) otherFormationsList.value = ['']
  } else {
    publicProfileForm.value.nurse_qualifications = q.filter((c) => c !== code && !String(c).startsWith('AUTRE:'))
    if (code === 'AUTRE') otherFormationsList.value = []
  }
}
function addOtherFormation() {
  otherFormationsList.value = [...otherFormationsList.value, '']
}
function removeOtherFormation(idx: number) {
  otherFormationsList.value = otherFormationsList.value.filter((_, i) => i !== idx)
}
function setOtherFormation(idx: number, value: string) {
  const list = [...otherFormationsList.value]
  if (idx >= list.length) return
  list[idx] = value
  otherFormationsList.value = list
}
const savingPublicProfile = ref(false)
const savingAccepting = ref(false)
const publicProfileSlugPrefix = computed(() => {
  if (isSubaccount.value || isDisplayedProfileLab.value) return 'cary.fr/laboratoire/'
  if (isProOwnProfile.value) return 'cary.fr/professionnel/'
  return 'cary.fr/infirmier/'
})

async function onPublicProfileToggle(value: boolean) {
  publicProfileForm.value.is_public_profile_enabled = value
  if (value && !publicProfileForm.value.public_slug) {
    if (isDisplayedProfileLab.value || isSubaccount.value) {
      generatePublicSlug()
    } else if (isNurse.value || isProOwnProfile.value) {
      generatePublicSlug()
    }
  }
  await savePublicProfile()
}

async function onAcceptingToggle(value: boolean) {
  isAcceptingAppointments.value = value
  const targetId = effectiveUserId.value
  if (!targetId) return
  savingAccepting.value = true
  try {
    const response = await apiFetch(`/users/${targetId}`, {
      method: 'PUT',
      body: { is_accepting_appointments: value },
    })
    if (response.success) {
      toast.add({
        title: value ? 'Rendez-vous activés' : 'Rendez-vous désactivés',
        description: value ? 'Les patients peuvent à nouveau réserver des créneaux.' : 'Les demandes de rendez-vous sont suspendues.',
        color: 'green',
      })
      await fetchCurrentUser()
    } else {
      isAcceptingAppointments.value = !value
      toast.add({ title: 'Erreur', description: response.error || 'Impossible d\'enregistrer', color: 'red' })
    }
  } catch (err: any) {
    isAcceptingAppointments.value = !value
    toast.add({ title: 'Erreur', description: err.message || 'Une erreur est survenue', color: 'red' })
  } finally {
    savingAccepting.value = false
  }
}
const publicProfileUrl = computed(() => {
  const slug = publicProfileForm.value.public_slug
  if (!slug) return '#'
  if (isSubaccount.value || isDisplayedProfileLab.value) return `/laboratoire/${slug}`
  if (isProOwnProfile.value) return `/professionnel/${slug}`
  return `/infirmier/${slug}`
})

const hasValidAddress = computed(() => {
  const addr = profileForm.value.address
  return addr && typeof addr === 'object' && addr.lat && addr.lng
})

// -- Catégories nurse --
const config = useRuntimeConfig()
const categoryPreferences = ref<any[]>([])
const loadingCategories = ref(false)
const updatingCategories = ref(new Set<string>())

// -- Horaires lab --
const DAYS = [
  { key: 'monday', label: 'Lundi' },
  { key: 'tuesday', label: 'Mardi' },
  { key: 'wednesday', label: 'Mercredi' },
  { key: 'thursday', label: 'Jeudi' },
  { key: 'friday', label: 'Vendredi' },
  { key: 'saturday', label: 'Samedi' },
  { key: 'sunday', label: 'Dimanche' },
]
// -- Documents patient --
const loadingDocuments = ref(false)
const documentError = ref<string | null>(null)
const documents = ref<Record<string, any>>({})
/** En création patient : fichiers sélectionnés avant d'avoir un user_id (uploadés après création) */
const pendingDocumentFiles = ref<Record<string, File>>({})
const documentFiles = ref<Record<string, File | null>>({
  carte_vitale: null,
  carte_mutuelle: null,
  autres_assurances: null,
})
const uploadingDocument = ref<string | null>(null)
const downloadingDocumentId = ref<string | null>(null)
const isResettingAfterUpload = ref<string | null>(null)

// ============================
// Chargement des données
// ============================

// Synchroniser la photo de profil avec l'avatar du header (layout dashboard)
watch(
  () =>
    hasProfilePhotoCard.value || isProOwnProfile.value ? publicProfileForm.value.profile_image_url : '',
  (url) => {
    profileImageForHeader.value = url || null
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  ++profileRouteRequest
  ++profileRequest
  profileImageForHeader.value = null
})

const loadPlanLimits = async () => {
  if (!hasCoverageZone.value && !isNurse.value) return
  try {
    const res = await apiFetch('/plan-limits', { method: 'GET' })
    if (res?.success && res?.data) planLimits.value = res.data
  } catch {
    planLimits.value = null
  }
}

let profileRouteRequest = 0
watch(
  () => [route.query.userId, route.query.relativeId, route.query.newPatient, route.query.newPreleveur] as const,
  () => { void initializeProfileFromRoute() },
)

onMounted(() => initializeProfileFromRoute())

const initializeProfileFromRoute = async () => {
  const routeRequest = ++profileRouteRequest
  ++profileRequest
  ++documentsRequest
  ++appointmentsRequest
  loading.value = true
  profileLoadError.value = ''
  documentsLoadError.value = ''
  documentError.value = null
  documents.value = {}
  pendingDocumentFiles.value = {}
  loadingDocuments.value = false
  uploadingDocument.value = null
  isResettingAfterUpload.value = null
  profileAppointments.value = []
  appointmentsLoadError.value = ''
  loadingAppointments.value = false
  publicProfileForm.value.public_slug = ''
  editingRelativeRelationship.value = null

  const uid = route.query.userId as string | undefined
  syncEditingRelativeIdFromRoute()
  const newPreleveur = route.query.newPreleveur === '1' || route.query.newPreleveur === 'true'
  if (newPreleveur && !user.value?.role) {
    await fetchCurrentUser()
    if (routeRequest !== profileRouteRequest) return
  }
  if (user.value?.role === 'lab' && newPreleveur) {
    newPatientMode.value = false
    newPreleveurMode.value = true
    editingUserId.value = null
    editedUserRole.value = 'preleveur'
    preleveurLabId.value = user.value?.id ?? ''
    profileForm.value = getDefaultProfileForm()
    initialForm.value = { ...profileForm.value }
    publicProfileForm.value.profile_image_url = ''
    loading.value = false
  } else if (
    staffManagesPatients.value &&
    (route.query.newPatient === '1' || route.query.newPatient === 'true')
  ) {
    newPreleveurMode.value = false
    newPatientMode.value = true
    createdPatientId.value = null
    newPatientBookingConsent.value = false
    editingUserId.value = null
    editedUserRole.value = null
    documents.value = {}
    pendingDocumentFiles.value = {}
    profileForm.value = getDefaultProfileForm()
    initialForm.value = { ...profileForm.value }
    publicProfileForm.value.profile_image_url = ''
    loading.value = false
  } else {
    newPreleveurMode.value = false
    newPatientMode.value = false
    if ((user.value?.role === 'super_admin' || staffManagesPatients.value) && uid) {
      editingUserId.value = uid
    } else {
      editingUserId.value = null
      editedUserRole.value = null
    }
    await loadProfile()
  }

  if (routeRequest !== profileRouteRequest || profileLoadError.value) return
  if (hasCoverageZone.value || isNurse.value) await loadPlanLimits()
  if (routeRequest !== profileRouteRequest) return
  if (user.value?.role === 'lab' && (newPreleveurMode.value || editingUserId.value)) {
    try {
      const subRes = await apiFetch('/lab/subaccounts', { method: 'GET' })
      if (routeRequest !== profileRouteRequest) return
      labSubaccountsForPreleveur.value = Array.isArray(subRes?.data) ? subRes.data : []
    } catch {
      if (routeRequest !== profileRouteRequest) return
      labSubaccountsForPreleveur.value = []
    }
  }
  const promises: Promise<void>[] = []
  if (hasCoverageZone.value && !newPreleveurMode.value && (!editingUserId.value || isAdmin.value)) promises.push(loadCoverage())
  if (isNurse.value || (isDisplayedProfileLab.value && isAdmin.value && editingUserId.value) || ((isDisplayedProfileLab.value || isSubaccount.value) && !editingUserId.value)) promises.push(loadCategoryPreferences())
  if (hasAppointmentsSection.value) promises.push(loadProfileAppointments())
  await Promise.all(promises)
  if (routeRequest !== profileRouteRequest) return
  if (import.meta.client && route.hash === '#securite') {
    await nextTick()
    document.getElementById('securite')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

const loadRelativeProfileForStaff = async () => {
  if (!editingUserId.value || !editingRelativeId.value) return
  const request = profileRequest
  const patientId = editingUserId.value
  const relativeId = editingRelativeId.value
  try {
    const res = await apiFetch(
      `/patient-relatives/${encodeURIComponent(editingRelativeId.value)}?patient_id=${encodeURIComponent(editingUserId.value)}`,
      { method: 'GET' },
    )
    if (request !== profileRequest || relativeId !== editingRelativeId.value || patientId !== editingUserId.value) return
    if (!res?.success || !res.data || res.data.id !== relativeId) {
      throw new Error('Impossible de charger la fiche du proche. Réessayez.')
    }
    const r = res.data as Record<string, unknown>
    const relativeProfileId = typeof r.profile_id === 'string' ? r.profile_id.trim() : ''
    if (relativeProfileId) {
      await navigateTo({ path: '/profile', query: { userId: relativeProfileId } }, { replace: true })
      return
    }
    editingRelativeRelationship.value =
      typeof r.relationship_type === 'string' ? r.relationship_type : null
    profileForm.value = {
      ...profileForm.value,
      first_name: String(r.first_name ?? ''),
      last_name: String(r.last_name ?? ''),
      email: String(r.email ?? ''),
      phone: String(r.phone ?? ''),
      birth_date: (r.birth_date as string | null) ?? null,
      gender: (r.gender as string | null) ?? null,
      address: (r.address as import('~/types/profile').ProfileForm['address']) ?? null,
      address_complement:
        (r.address as { complement?: string | null } | null)?.complement ?? null,
    }
    initialForm.value = { ...profileForm.value }
  } catch (err: unknown) {
    if (request === profileRequest) throw err
  }
}

const loadProfile = async () => {
  if (newPreleveurMode.value || newPatientMode.value) return
  const request = ++profileRequest
  const targetId = effectiveUserId.value
  loading.value = true
  profileLoadError.value = ''
  try {
    let userData: any
    if (editingUserId.value && (user.value?.role === 'super_admin' || staffManagesPatients.value)) {
      const res = await apiFetch(`/users/${encodeURIComponent(targetId)}`, { method: 'GET' })
      userData = res?.success ? res.data : null
    } else {
      userData = await fetchCurrentUser()
    }
    if (request !== profileRequest) return
    if (!userData || (targetId && userData.id !== targetId)) throw new Error('Impossible de charger ce profil. Réessayez.')

    editedUserRole.value = userData.role ?? null
    patientShare.value = (userData.patient_share as PatientFileShares | undefined) ?? null
    if (user.value?.role === 'super_admin' && editingUserId.value) {
      adminEditedUser.value = userData
      try {
        const incRes = await apiFetch(`/users/${editingUserId.value}/incidents`, { method: 'GET' })
        if (request !== profileRequest) return
        adminIncidents.value = incRes?.success && incRes?.data?.incidents ? incRes.data.incidents : []
      } catch (_e) {
        if (request === profileRequest) adminIncidents.value = []
      }
    } else {
      adminEditedUser.value = null
      adminIncidents.value = []
    }

    if (request !== profileRequest) return
    profileForm.value = {
      first_name: userData.first_name || '',
      last_name: userData.last_name || '',
      email: userData.email || '',
      email_display: (userData as { email_display?: string | null }).email_display ?? null,
      phone: userData.phone || '',
      name: userData.name || userData.company_name || '',
      rpps: userData.rpps || userData.adeli || '',
      siret: userData.siret || '',
      adeli: userData.adeli || '',
      emploi: userData.emploi || null,
      birth_date: userData.birth_date || null,
      nir: (userData as { nir?: string | null }).nir || null,
      gender: userData.gender || null,
      address: userData.address || null,
      address_complement: userData.address?.complement || null,
    }
    prescriptionSignaturePng.value =
      (userData as { prescription_signature_png?: string | null }).prescription_signature_png ?? null
    initialForm.value = { ...profileForm.value }

    if (isNurse.value) {
      isAcceptingAppointments.value = ![false, 0, '0'].includes(userData.is_accepting_appointments)
    }

    if (hasPublicProfile.value) {
      const defaultHours = Object.fromEntries(DAYS.map((d) => [d.key, { start: '', end: '' }]))
      publicProfileForm.value = {
        is_public_profile_enabled: [true, 1, '1'].includes(userData.is_public_profile_enabled),
        public_slug: userData.public_slug || '',
        profile_image_url: userData.profile_image_url || '',
        cover_image_url: userData.cover_image_url || '',
        biography: userData.biography || '',
        website_url: userData.website_url || '',
        opening_hours: userData.opening_hours && typeof userData.opening_hours === 'object' ? { ...defaultHours, ...userData.opening_hours } : defaultHours,
        social_links: userData.social_links && typeof userData.social_links === 'object' ? { ...userData.social_links } : { facebook: '', linkedin: '', instagram: '' },
        years_experience: userData.years_experience || null,
        nurse_qualifications: Array.isArray(userData.nurse_qualifications) ? [...userData.nurse_qualifications] : [],
      }
      if (!publicProfileForm.value.public_slug) {
        generatePublicSlug()
      }
      const quals = publicProfileForm.value.nurse_qualifications || []
      otherFormationsList.value = quals
        .filter((s: string) => typeof s === 'string' && s.startsWith('AUTRE:'))
        .map((s: string) => s.slice(6))
      if (otherFormationsList.value.length > 0 && !quals.includes('AUTRE')) {
        publicProfileForm.value.nurse_qualifications = [...quals, 'AUTRE']
      }
    }
    if (isPatient.value && !editingUserId.value) {
      publicProfileForm.value.profile_image_url = userData.profile_image_url || ''
      publicProfileForm.value.cover_image_url = ''
    }
    if (isProOwnProfile.value && userData.role === 'pro') {
      publicProfileForm.value.profile_image_url = userData.profile_image_url || ''
      publicProfileForm.value.cover_image_url = ''
      publicProfileForm.value.biography = userData.biography || ''
      publicProfileForm.value.website_url = userData.website_url || ''
      publicProfileForm.value.social_links =
        userData.social_links && typeof userData.social_links === 'object'
          ? { facebook: '', linkedin: '', instagram: '', ...userData.social_links }
          : { facebook: '', linkedin: '', instagram: '' }
      pharmacyAcceptsClickCollect.value = !isDisabledApiFlag(userData.pharmacy_accepts_click_collect)
      pharmacyAcceptsHomeDelivery.value = !isDisabledApiFlag(userData.pharmacy_accepts_home_delivery)
      pharmacyOrdersPaused.value = isEnabledApiFlag(userData.pharmacy_orders_paused)
      pharmacyClickCollectDays.value = Array.isArray(userData.pharmacy_click_collect_days_json)
        ? userData.pharmacy_click_collect_days_json
        : [1, 2, 3, 4, 5, 6]
      pharmacyHomeDeliveryDays.value = Array.isArray(userData.pharmacy_home_delivery_days_json)
        ? userData.pharmacy_home_delivery_days_json
        : [1, 2, 3, 4, 5, 6]
    }
    if (userData.role === 'preleveur') {
      publicProfileForm.value.profile_image_url = userData.profile_image_url || ''
      publicProfileForm.value.cover_image_url = ''
      if (user.value?.role === 'lab') {
        preleveurLabId.value = userData.lab_id || user.value?.id || ''
      }
      if (user.value?.role === 'super_admin') {
        adminPreleveurLabId.value = userData.lab_id || ''
        await loadAdminCreateDependencies()
        if (request !== profileRequest) return
      }
    } else if (user.value?.role === 'super_admin') {
      adminPreleveurLabId.value = ''
    }
    if (shouldLoadPatientDossierDocuments.value) {
      await loadDocuments()
      if (request !== profileRequest) return
    }
    if (userData.role === 'lab' || userData.role === 'subaccount') {
      const defaultHours = Object.fromEntries(DAYS.map((d) => [d.key, { start: '', end: '' }]))
      publicProfileForm.value.profile_image_url = userData.profile_image_url || ''
      publicProfileForm.value.cover_image_url = userData.cover_image_url || ''
      publicProfileForm.value.is_public_profile_enabled = [true, 1, '1'].includes(userData.is_public_profile_enabled)
      publicProfileForm.value.public_slug = userData.public_slug || ''
      publicProfileForm.value.website_url = userData.website_url || ''
      publicProfileForm.value.opening_hours = userData.opening_hours && typeof userData.opening_hours === 'object' ? { ...defaultHours, ...userData.opening_hours } : defaultHours
      publicProfileForm.value.social_links = userData.social_links && typeof userData.social_links === 'object' ? { ...userData.social_links } : { facebook: '', linkedin: '', instagram: '' }
      isAcceptingAppointments.value = ![false, 0, '0'].includes(userData.is_accepting_appointments)
      const hours = userData.min_booking_lead_time_hours
      minBookingLeadTimeHours.value = [0, 24, 48, 72].includes(Number(hours)) ? Number(hours) : 48
      acceptRdvSaturday.value = ![false, 0, '0'].includes(userData.accept_rdv_saturday)
      acceptRdvSunday.value = ![false, 0, '0'].includes(userData.accept_rdv_sunday)
    }
    if (isEditingRelativeProfile.value) {
      await loadRelativeProfileForStaff()
    }
  } catch (err: any) {
    if (request === profileRequest) profileLoadError.value = err.message || 'Impossible de charger le profil. Réessayez.'
  } finally {
    if (request === profileRequest) loading.value = false
  }
}

// ============================
// Sauvegarde profil
// ============================

/** @returns true seulement si le profil a bien été enregistré (validation et serveur OK). */
const saveProfile = async (fromSaveAll = false): Promise<boolean> => {
  if (profileLoadError.value || loading.value) return false
  if (!fromSaveAll && saving.value) return false
  if (!fromSaveAll) saving.value = true
  let saved = false
  try {
    if (newPreleveurMode.value) {
      const { first_name, last_name, email, phone } = profileForm.value
      if (!email?.trim() || !first_name?.trim() || !last_name?.trim()) {
        toast.add({ title: 'Champs requis manquants (email, prénom, nom)', color: 'red' })
        return false
      }
      const res = await apiFetch('/lab/preleveurs', {
        method: 'POST',
        body: {
          email: email.trim(),
          first_name: first_name.trim(),
          last_name: last_name.trim(),
          phone: phone?.trim() || null,
          lab_id: preleveurLabId.value?.trim() || user.value?.id || null,
        },
      })
      if (res?.success) {
        toast.add({ title: 'Préleveur créé', color: 'green' })
        await navigateTo('/lab/preleveurs')
      } else {
        toast.add({ title: 'Erreur', description: res?.error || 'Impossible de créer le préleveur', color: 'red' })
      }
      return false
    }

    if (newPatientMode.value) {
      const { first_name, last_name, email, phone, address } = profileForm.value
      if (!first_name?.trim() || !last_name?.trim() || !phone?.trim()) {
        toast.add({ title: 'Champs requis', description: 'Prénom, nom et téléphone sont obligatoires.', color: 'red' })
        return false
      }
      if (!staffManagesPatients.value && !email?.trim()) {
        toast.add({ title: 'Champs requis', description: 'Email, prénom, nom et téléphone sont obligatoires.', color: 'red' })
        return false
      }
      if (!newPatientBookingConsent.value) {
        toast.add({
          title: 'Consentement requis',
          description: 'Veuillez confirmer le consentement du patient pour la prise de rendez-vous.',
          color: 'red',
        })
        return false
      }
      const addressBody = address && typeof address === 'object' && address.label?.trim()
        ? { label: address.label.trim(), lat: address.lat, lng: address.lng }
        : null
      const bodyPatient: Record<string, unknown> = {
        first_name: first_name.trim(),
        last_name: last_name.trim(),
        phone: phone.trim(),
        birth_date: profileForm.value.birth_date?.trim() || null,
        nir: profileForm.value.nir?.trim() || null,
        gender: profileForm.value.gender?.trim() || null,
        address: addressBody,
      }
      if (email?.trim()) bodyPatient.email = email.trim()
      bodyPatient.patient_booking_consent = true
      if (!createdPatientId.value) {
        const res = await apiFetch('/patients', { method: 'POST', body: bodyPatient })
        if (!res?.success || !res.data?.id) {
          throw new Error(res?.error || 'Impossible de créer le patient. Réessayez.')
        }
        createdPatientId.value = String(res.data.id)
      }
      const newPatientId = createdPatientId.value
      documentError.value = null
      for (const [docType, file] of Object.entries(pendingDocumentFiles.value)) {
        if (!file) continue
        uploadingDocument.value = docType
        try {
          const formData = new FormData()
          formData.append('file', file)
          formData.append('document_type', docType)
          formData.append('user_id', newPatientId)
          const uploadRes = await apiFetch('/patient-documents/upload', { method: 'POST', body: formData })
          if (!uploadRes?.success) throw new Error(uploadRes?.error || 'Le document n’a pas été enregistré.')
          delete pendingDocumentFiles.value[docType]
          documents.value[docType] = {
            file_name: file.name, document_type: docType,
            medical_document_id: uploadRes.data?.id ?? '',
            updated_at: new Date().toISOString(),
          }
        } catch (err: any) {
          documentError.value = err.message || 'Impossible d’envoyer ce document. Réessayez.'
          return false
        } finally { uploadingDocument.value = null }
      }
      toast.add({ title: 'Patient créé', color: 'green' })
      const r = user.value?.role
      const base = r === 'pro' ? '/pro' : r === 'nurse' ? '/nurse' : r === 'lab' ? '/lab' : r === 'preleveur' ? '/preleveur' : '/subaccount'
      await navigateTo(`${base}/appointments/new?patient_id=${encodeURIComponent(newPatientId)}`)
      return false
    }

    const targetId = effectiveUserId.value
    if (!targetId) return false

    if (isEditingRelativeProfile.value && editingRelativeId.value) {
      if (!relativeEditBookingConsent.value) {
        toast.add({
          title: 'Consentement requis',
          description: 'Confirmez le consentement du patient avant d’enregistrer.',
          color: 'red',
        })
        return false
      }
      const relativeBody: Record<string, unknown> = {
        patient_booking_consent: true,
        first_name: profileForm.value.first_name,
        last_name: profileForm.value.last_name,
        phone: profileForm.value.phone || null,
        birth_date: profileForm.value.birth_date || null,
        gender: profileForm.value.gender || null,
        email: profileForm.value.email || null,
      }
      if (profileForm.value.address) {
        relativeBody.address = {
          ...profileForm.value.address,
          complement: profileForm.value.address_complement || null,
        }
      } else {
        relativeBody.address = null
      }
      const relativeRes = await apiFetch(
        `/patient-relatives/${encodeURIComponent(editingRelativeId.value)}?patient_id=${encodeURIComponent(editingUserId.value!)}`,
        { method: 'PUT', body: relativeBody },
      )
      if (relativeRes.success) {
        if (!fromSaveAll) {
          toast.add({
            title: 'Profil mis à jour',
            description: 'Les informations du proche ont été enregistrées.',
            color: 'green',
          })
        }
        await loadRelativeProfileForStaff()
      } else {
        toast.add({
          title: 'Erreur',
          description: relativeRes.error || 'Impossible de sauvegarder',
          color: 'red',
        })
      }
      return relativeRes.success === true
    }

    if (isNurse.value && !profileForm.value.gender?.trim()) {
      toast.add({
        title: 'Genre requis',
        description: 'Indiquez Homme, Femme ou Autre pour le matching des rendez-vous soins.',
        color: 'red',
      })
      if (!fromSaveAll) saving.value = false
      return false
    }

    if (isNurse.value) {
      const profErr = validateProfessionalId(profileForm.value.rpps || '')
      if (profErr) {
        toast.add({
          title: 'Identifiant invalide',
          description: profErr,
          color: 'red',
        })
        if (!fromSaveAll) saving.value = false
        return false
      }
    }

    const body: any = {
      first_name: profileForm.value.first_name,
      last_name: profileForm.value.last_name,
      phone: profileForm.value.phone || null,
    }

    // Champs spécifiques par rôle
    if (isNurse.value) {
      const split = splitProfessionalId(profileForm.value.rpps || '')
      body.professional_id = profileForm.value.rpps?.replace(/\s/g, '') || null
      body.rpps = split.rpps
      body.adeli = split.adeli
      body.is_accepting_appointments = isAcceptingAppointments.value
      body.gender = profileForm.value.gender?.trim() || null
    }
    if (role.value === 'pro') {
      if (isProIpaEmploi(profileForm.value.emploi)) {
        const profErr = validateProfessionalId(profileForm.value.rpps || '')
        if (profErr) {
          toast.add({
            title: 'Identifiant invalide',
            description: profErr,
            color: 'red',
          })
          if (!fromSaveAll) saving.value = false
          return false
        }
        const split = splitProfessionalId(profileForm.value.rpps || '')
        body.professional_id = profileForm.value.rpps?.replace(/\s/g, '') || null
        body.rpps = split.rpps
        body.adeli = split.adeli
      } else if (profileForm.value.rpps?.replace(/\s/g, '')) {
        body.rpps = profileForm.value.rpps.replace(/\s/g, '')
      }
      body.emploi = profileForm.value.emploi?.trim() || null
      if (isPharmacyOwnProfile.value) {
        body.pharmacy_accepts_click_collect = !!pharmacyAcceptsClickCollect.value
        body.pharmacy_accepts_home_delivery = !!pharmacyAcceptsHomeDelivery.value
        body.pharmacy_orders_paused = !!pharmacyOrdersPaused.value
        body.pharmacy_click_collect_days_json = pharmacyClickCollectDays.value
        body.pharmacy_home_delivery_days_json = pharmacyHomeDeliveryDays.value
      }
      if (!editingUserId.value) {
        body.profile_image_url = publicProfileForm.value.profile_image_url || null
        body.biography = publicProfileForm.value.biography?.trim() || null
        body.website_url = publicProfileForm.value.website_url?.trim() || null
        body.public_slug = publicProfileForm.value.public_slug || null
        body.is_public_profile_enabled = !!publicProfileForm.value.is_public_profile_enabled
        const sl = publicProfileForm.value.social_links
        body.social_links = sl && (sl.facebook || sl.linkedin || sl.instagram) ? sl : null
      }
    }
    if (isPreleveur.value) {
      body.profile_image_url = publicProfileForm.value.profile_image_url || null
      body.website_url = publicProfileForm.value.website_url?.trim() || null
      const sl = publicProfileForm.value.social_links
      body.social_links = sl && (sl.facebook || sl.linkedin || sl.instagram) ? sl : null
      if (user.value?.role === 'lab' && editingUserId.value && preleveurLabId.value) {
        body.lab_id = preleveurLabId.value
      }
      if (isAdmin.value && editingUserId.value && adminPreleveurLabId.value) {
        body.lab_id = adminPreleveurLabId.value
      }
    }
    if (role.value === 'lab' || role.value === 'subaccount') {
      body.company_name = profileForm.value.name?.trim() || null
      body.siret = profileForm.value.siret?.trim() || null
      // Régénérer le slug si le nom a changé (pour 301 propre depuis l’ancien slug)
      if (profileForm.value.name?.trim() !== initialForm.value.name?.trim()) {
        generatePublicSlug()
      }
      body.public_slug = publicProfileForm.value.public_slug || null
      body.profile_image_url = publicProfileForm.value.profile_image_url || null
      body.cover_image_url = publicProfileForm.value.cover_image_url || null
      body.is_public_profile_enabled = !!publicProfileForm.value.is_public_profile_enabled
      body.is_accepting_appointments = !!isAcceptingAppointments.value
      body.min_booking_lead_time_hours = minBookingLeadTimeHours.value
      body.accept_rdv_saturday = !!acceptRdvSaturday.value
      body.accept_rdv_sunday = !!acceptRdvSunday.value
      body.website_url = publicProfileForm.value.website_url || null
      body.opening_hours = publicProfileForm.value.opening_hours || null
      const sl = publicProfileForm.value.social_links
      body.social_links = sl && (sl.facebook || sl.linkedin || sl.instagram) ? sl : null
    }
    if (isPatient.value) {
      body.birth_date = profileForm.value.birth_date || null
      body.nir = profileForm.value.nir?.trim() || null
      body.gender = profileForm.value.gender || null
      if (!editingUserId.value) {
        body.profile_image_url = publicProfileForm.value.profile_image_url || null
      }
    }

    // Adresse
    if (profileForm.value.address) {
      body.address = {
        ...profileForm.value.address,
        ...(isPatient.value && { complement: profileForm.value.address_complement || null }),
      }
    } else {
      body.address = null
    }

    const response = await apiFetch(`/users/${targetId}`, {
      method: 'PUT',
      body,
    })

    if (response.success) {
      if (!fromSaveAll) {
        toast.add({
          title: 'Profil mis à jour',
          description: editingUserId.value ? 'Les informations du préleveur ont été enregistrées.' : 'Vos informations ont été enregistrées avec succès.',
          color: 'green',
        })
      }
      saved = true
      // saveAll recharge une seule fois à la fin : recharger ici écraserait la photo avant savePublicProfile
      if (editingUserId.value) initialForm.value = { ...profileForm.value }
      else if (!fromSaveAll) await loadProfile()
    } else {
      toast.add({ title: 'Erreur', description: response.error || 'Impossible de sauvegarder', color: 'red' })
    }
  } catch (err: any) {
    toast.add({ title: 'Erreur', description: err.message || 'Une erreur est survenue', color: 'red' })
  } finally {
    if (!fromSaveAll) saving.value = false
  }
  return saved
}

function onProfileFormUpdate(v: import('~/types/profile').ProfileForm | null | undefined) {
  if (v == null || typeof v !== 'object') return
  // Ne jamais utiliser Object.assign(target, v) : en Nuxt/hydration target peut être undefined → merge immuable
  const current = profileForm.value
  const base = current != null && typeof current === 'object' ? current : getDefaultProfileForm()
  profileForm.value = { ...base, ...v }
}

// ============================
// Fiche patient (soignant, labo, pharmacie, admin) : lecture d'abord, onglets, « Modifier » en panneau
// ============================

const isPatientRecordView = computed(
  () =>
    !!editingUserId.value &&
    role.value === 'patient' &&
    !newPatientMode.value &&
    !newPreleveurMode.value &&
    (staffManagesPatients.value || isAdmin.value),
)
const isPharmacyViewer = computed(() => pharmacyUiFlags.value?.is_pharmacy_account === true)
const receivedShare = computed(() => patientShare.value?.received?.[0] ?? null)
const showRecordHistory = computed(
  () => isPatientRecordView.value && !isPharmacyViewer.value && (showPatientProfileHistory.value || shareRestricted.value),
)
const recordHistory = usePatientRecordHistory(effectiveUserId, editingRelativeId, showRecordHistory)

const recordFullName = computed(() => {
  const f = profileFormSafe.value
  if ((role.value === 'lab' || role.value === 'subaccount') && f.name?.trim()) return f.name.trim()
  return [f.first_name, f.last_name].filter(Boolean).join(' ').trim()
})
const recordHeaderTitle = computed(() =>
  (isPatientRecordView.value || isAdminUserView.value) && recordFullName.value ? recordFullName.value : profilePageTitle.value,
)
/** « Simone L. » : discussion et fil d'Ariane sans le nom complet. */
const recordShortName = computed(() => {
  const first = profileFormSafe.value.first_name?.trim() ?? ''
  const last = profileFormSafe.value.last_name?.trim() ?? ''
  return [first, last ? `${last.charAt(0)}.` : ''].filter(Boolean).join(' ')
})

/** « Femme, 85 ans · Née le 17/02/1941 · Marseille » (+ lien pour un proche). */
const recordMetaParts = computed(() => {
  const f = profileFormSafe.value
  const parts: string[] = []
  const female = f.gender === 'female'
  const genderLabel = f.gender === 'female' ? 'Femme' : f.gender === 'male' ? 'Homme' : ''
  const birth = f.birth_date ? new Date(`${String(f.birth_date).slice(0, 10)}T12:00:00`) : null
  const validBirth = birth && !Number.isNaN(birth.getTime()) ? birth : null
  let age = ''
  if (validBirth) {
    const now = new Date()
    let years = now.getFullYear() - validBirth.getFullYear()
    const m = now.getMonth() - validBirth.getMonth()
    if (m < 0 || (m === 0 && now.getDate() < validBirth.getDate())) years--
    age = `${years} ans`
  }
  const first = [genderLabel, age].filter(Boolean).join(', ')
  if (first) parts.push(first)
  if (validBirth) parts.push(`${female ? 'Née' : 'Né'} le ${validBirth.toLocaleDateString('fr-FR')}`)
  const city = String(f.address?.label ?? '').match(/\b\d{5}\s+([^,]+)/)?.[1]?.trim()
  if (city) parts.push(city)
  if (isEditingRelativeProfile.value) {
    const rel = editingRelativeRelationship.value
    parts.push(rel ? `Proche · ${getRelativeRelationshipLabel(rel)}` : 'Proche du titulaire')
  }
  return parts
})

/** Allergies déclarées (carnet de santé), rappelées sous le nom : information de sécurité pour les soins. */
const recordAllergies = ref('')
async function loadRecordAllergies() {
  recordAllergies.value = ''
  if (!isPatientRecordView.value || !showStaffPatientHealthRecord.value || !effectiveUserId.value) return
  const patientId = effectiveUserId.value
  try {
    const res = await apiFetch<{
      success: boolean
      data?: { sections?: Array<{ id: string; items: Array<{ display?: string }> }> }
    }>(`/patients/${encodeURIComponent(patientId)}/health-record`)
    if (patientId !== effectiveUserId.value) return
    const items = res.data?.sections?.find((s) => s.id === 'allergies')?.items ?? []
    const values = items
      .map((i) => String(i.display ?? '').trim())
      .filter((v) => v && v !== '—' && v !== 'Non renseigné' && !/^(non|aucune?)$/i.test(v))
    recordAllergies.value = values.join(', ')
  } catch {
    // Pas d'alerte si le carnet n'est pas lisible : l'onglet Carnet affiche l'erreur.
  }
}
watch([effectiveUserId, showStaffPatientHealthRecord, isPatientRecordView], () => { void loadRecordAllergies() }, { immediate: true })

const recordTab = ref('rdv')
const recordTabs = computed<RecordTab[]>(() => {
  const tabs: (RecordTab & { secondary?: boolean })[] = []
  const pharmacy = isPharmacyViewer.value
  const labViewer = ['lab', 'subaccount', 'preleveur'].includes(user.value?.role ?? '')
  if (showRecordHistory.value) {
    tabs.push({ id: 'rdv', label: labViewer ? 'Prélèvements' : 'Rendez-vous', count: recordHistory.total.value || null })
  }
  if (showStaffCareTeamPanels.value) tabs.push({ id: 'trans', label: 'Transmissions' })
  if (showRecordHistory.value && !isAdmin.value) {
    tabs.push({ id: 'ordo', label: 'Ordonnances et résultats', count: recordHistory.documentsCount.value || null })
  }
  if (showStaffPatientHealthRecord.value) tabs.push({ id: 'carnet', label: 'Carnet de santé' })
  const ordersTab = { id: 'pharma', label: 'Commandes pharmacie', secondary: !pharmacy }
  if (pharmacy) tabs.unshift(ordersTab)
  if (!shareRestricted.value && shouldLoadPatientDossierDocuments.value) {
    tabs.push({ id: 'docs', label: 'Documents administratifs', count: Object.keys(documents.value).length || null, secondary: true })
  }
  if (!pharmacy && !shareRestricted.value && showPatientProfileHistory.value) tabs.push(ordersTab)
  // Au-delà de quatre onglets, les secondaires passent dans « Plus » (barre lisible jusqu'à 1280 px).
  const overflow = tabs.length > 4
  return tabs.map(({ secondary, ...t }) => ({ ...t, more: overflow && secondary }))
})
watch(recordTabs, (tabs) => {
  if (tabs.length && !tabs.some((t) => t.id === recordTab.value)) recordTab.value = tabs[0]!.id
}, { immediate: true })

const recordAppointmentBasePath = computed(() => {
  const r = user.value?.role
  if (r === 'super_admin') return '/admin/appointments'
  if (r === 'pro' && !isPharmacyViewer.value) return '/pro/appointments'
  if (r === 'nurse' || r === 'lab' || r === 'subaccount' || r === 'preleveur') return `/${r}/appointments`
  return null
})
const newAppointmentPath = computed(() => {
  const r = user.value?.role
  if (editingRelativeId.value || !r || isPharmacyViewer.value) return null
  if (!['pro', 'nurse', 'lab', 'subaccount', 'preleveur'].includes(r)) return null
  return `/${r}/appointments/new?patient_id=${encodeURIComponent(effectiveUserId.value)}`
})
const pharmacyOrderPath = computed(() => {
  const r = user.value?.role
  return r === 'pro' || r === 'nurse' ? `/${r}/commandes-pharmacie/new?patient_id=${encodeURIComponent(effectiveUserId.value)}` : null
})
const recordPrimaryAction = computed(() => {
  if (isPharmacyViewer.value && pharmacyOrderPath.value) {
    return { label: 'Nouvelle commande', icon: 'i-lucide-pill', to: pharmacyOrderPath.value }
  }
  if (newAppointmentPath.value) return { label: 'Créer un rendez-vous', icon: 'i-lucide-calendar-plus', to: newAppointmentPath.value }
  return null
})
const canEditPatientRecord = computed(
  () => !shareRestricted.value && !isPharmacyViewer.value && (staffManagesPatients.value || isAdmin.value),
)
const canShareRecord = computed(() => showStaffCareTeamPanels.value && !shareRestricted.value)
const recordMoreItems = computed(() => {
  if (isAdmin.value) {
    return [[{ label: 'Supprimer le compte', icon: 'i-lucide-trash-2', color: 'error' as const, onSelect: () => { void adminDeleteUser() } }]]
  }
  const items: { label: string; icon: string; onSelect: () => void }[] = []
  if (canShareRecord.value) {
    items.push({
      label: 'Demander un avis',
      icon: 'i-lucide-stethoscope',
      onSelect: () => { void navigateTo(`/partages/nouveau?patient=${encodeURIComponent(effectiveUserId.value)}&kind=opinion`) },
    })
  }
  if (!isPharmacyViewer.value && pharmacyOrderPath.value) {
    const to = pharmacyOrderPath.value
    items.push({ label: 'Nouvelle commande pharmacie', icon: 'i-lucide-pill', onSelect: () => { void navigateTo(to) } })
  }
  return items.length ? [items] : []
})

/** Navigation par sections : profil d'un soignant, labo, préleveur (le sien ou vu par l'admin). */
const showProfileSectionNav = computed(
  () => role.value !== 'patient' && !isPatientRecordView.value && !newPatientMode.value && !newPreleveurMode.value,
)
const profileSectionNavItems = computed(() => [
  { id: 'identite', label: 'Identité' },
  { id: 'compte', label: 'Compte' },
  { id: 'secteur', label: 'Secteur' },
  { id: 'presentation', label: 'Présentation' },
  { id: 'liens', label: 'Site et réseaux' },
  { id: 'horaires', label: 'Horaires' },
  { id: 'soins', label: 'Soins proposés' },
  { id: 'historique', label: 'Rendez-vous' },
  { id: 'parametres', label: 'Paramètres' },
  { id: 'photo', label: 'Photo' },
  { id: 'signature', label: 'Signature' },
  { id: 'securite', label: 'Sécurité' },
])

/** Admin sur la fiche d'un soignant, labo, préleveur ou sous-compte (pas un patient). */
const isAdminUserView = computed(
  () => isAdmin.value && !!editingUserId.value && !isPatientRecordView.value && !newPreleveurMode.value && !isEditingRelativeProfile.value,
)
const ADMIN_ROLE_LABELS: Record<string, string> = {
  nurse: 'Infirmier(ère)',
  pro: 'Professionnel de santé',
  lab: 'Laboratoire',
  subaccount: 'Site de laboratoire',
  preleveur: 'Préleveur',
  super_admin: 'Administrateur',
}
const adminUserRoleLabel = computed(() => ADMIN_ROLE_LABELS[role.value ?? ''] ?? 'Utilisateur')
/** « Médecin généraliste · RPPS 10101010101 · Marseille · Inscrit le 2 déc. 2026 ». */
const adminUserMetaParts = computed(() => {
  const f = profileFormSafe.value
  const parts: string[] = []
  if (f.emploi?.trim()) parts.push(f.emploi.trim())
  if (f.rpps?.trim()) parts.push(`RPPS ${f.rpps.trim()}`)
  const city = String(f.address?.label ?? '').match(/\b\d{5}\s+([^,]+)/)?.[1]?.trim()
  if (city) parts.push(city)
  if (adminEditedUser.value?.created_at) parts.push(`Inscription le ${formatDateShort(adminEditedUser.value.created_at)}`)
  return parts
})
const adminUserMoreItems = computed(() => [
  [{ label: 'Supprimer l’utilisateur', icon: 'i-lucide-trash-2', color: 'error' as const, onSelect: () => { void adminDeleteUser() } }],
])
const adminIsBanned = computed(() => {
  const until = adminEditedUser.value?.banned_until
  return !!until && new Date(until) > new Date()
})

const adminAccountStatus = computed(() => {
  const u = adminEditedUser.value
  if (u?.banned_until && new Date(u.banned_until) > new Date('9999-12-30')) return { label: 'Banni', color: 'error' as const }
  if (u && adminIsSuspended(u)) return { label: 'Suspendu', color: 'warning' as const }
  return { label: 'Actif', color: 'success' as const }
})

const recordEditOpen = ref(false)
const recordContactRef = ref<{ reloadPhones: () => Promise<void> } | null>(null)
function openRecordEdit() {
  recordEditOpen.value = true
}
async function saveRecordEdit() {
  if (!(await saveAll())) return
  recordEditOpen.value = false
  void recordContactRef.value?.reloadPhones()
}

const shareChat = ref<{ id: string; peer: string } | null>(null)
const shareChatOpen = ref(false)
function openShareChat(shareId: string, peer: string) {
  shareChat.value = { id: shareId, peer }
  shareChatOpen.value = true
}
// Notification « nouveau message » (?discussion=1) : la discussion du partage reçu s'ouvre directement.
watch(
  () => [route.query.discussion, receivedShare.value?.share_id] as const,
  ([discussion]) => {
    const r = receivedShare.value
    if (discussion === '1' && r && !shareChatOpen.value && shareChat.value === null) openShareChat(r.share_id, r.shared_by)
  },
  { immediate: true },
)

// Fil d'Ariane « Patients › Simone Leroy » (layout dashboard).
const breadcrumbDetailLabel = useState<string>('breadcrumbDetailLabel', () => '')
watch([isPatientRecordView, isAdminUserView, recordFullName], ([onRecord, onUser, name]) => {
  const on = onRecord || onUser
  breadcrumbDetailLabel.value = on ? name : ''
}, { immediate: true })
onBeforeUnmount(() => { breadcrumbDetailLabel.value = '' })

function onSavePersonalInfo(formData: import('~/types/profile').ProfileForm) {
  if (formData == null || typeof formData !== 'object') return
  const base = profileForm.value != null && typeof profileForm.value === 'object' ? profileForm.value : getDefaultProfileForm()
  profileForm.value = { ...base, ...formData }
  saveProfile()
}

/** Enregistre identité, zone et fiche publique ; renvoie false à la première erreur (déjà affichée). */
async function saveAll(): Promise<boolean> {
  const data = personalInfoRef.value?.getFormData?.()
  if (data != null && typeof data === 'object') {
    const base = profileForm.value != null && typeof profileForm.value === 'object' ? profileForm.value : getDefaultProfileForm()
    profileForm.value = { ...base, ...data }
  }

  saving.value = true
  try {
    // Chaque étape affiche déjà son erreur : on s'arrête à la première, sans faux « Enregistré ».
    if (!(await saveProfile(true))) return false
    if (hasCoverageZone.value && hasValidAddress.value && !(await saveCoverage(true))) return false
    if (hasPublicProfile.value && !(await savePublicProfile(true))) return false
    if (!editingUserId.value) await loadProfile()
    toast.add({ title: 'Enregistré', description: 'Toutes les modifications ont été enregistrées.', color: 'green' })
    return true
  } catch {
    // Erreurs déjà affichées par les sous-fonctions
    return false
  } finally {
    saving.value = false
  }
}

const resetForm = () => {
  const base = initialForm.value
  profileForm.value = base != null && typeof base === 'object' ? { ...base } : getDefaultProfileForm()
}

// ============================
// Zone de couverture
// ============================

const loadCoverage = async () => {
  try {
    const coverageRole = role.value === 'subaccount' ? 'subaccount' : role.value
    const response = await apiFetch(`/coverage-zones?owner_id=${effectiveUserId.value}&role=${coverageRole}`, { method: 'GET' })
    if (response.success && response.data?.length > 0) {
      coverageZone.value = response.data[0]
      if (coverageZone.value.radius_km) {
        const r = Number(coverageZone.value.radius_km)
        coverageHalfSideKm.value = Math.min(r, maxRadiusKm.value)
      }
      const { resolveCoverageVertices, toPolygonPayload } = await import('@oneandlab/shared-utils')
      if (profileForm.value.address?.lat != null && profileForm.value.address?.lng != null) {
        const center = {
          lat: Number(profileForm.value.address.lat),
          lng: Number(profileForm.value.address.lng),
        }
        coverageVertices.value = resolveCoverageVertices(
          center,
          coverageHalfSideKm.value,
          coverageZone.value.bounds_json,
        )
        coverageBounds.value = toPolygonPayload(coverageVertices.value)
      } else if (coverageZone.value.bounds_json) {
        coverageBounds.value = coverageZone.value.bounds_json
        coverageVertices.value = coverageZone.value.bounds_json.vertices ?? null
      }
    } else {
      coverageZone.value = null
    }
  } catch {
    // Valeurs par défaut conservées
  }
}

async function onCoverageEditorSave(payload: {
  halfSideKm: number
  bounds: { min_lat: number; max_lat: number; min_lng: number; max_lng: number; vertices: { lat: number; lng: number }[] }
  vertices: { lat: number; lng: number }[]
}) {
  coverageHalfSideKm.value = payload.halfSideKm
  coverageBounds.value = payload.bounds
  coverageVertices.value = payload.vertices
  await saveCoverage(false)
}

const saveCoverage = async (fromSaveAll = false) => {
  if (!hasValidAddress.value || !profileForm.value.address) {
    toast.add({ title: 'Adresse requise', description: "Définissez d'abord votre adresse.", color: 'red' })
    return false
  }
  if (!fromSaveAll) savingCoverage.value = true
  try {
    const lat = Number(profileForm.value.address.lat)
    const lng = Number(profileForm.value.address.lng)
    const { ensureSixVertices, toPolygonPayload, maxVertexDistanceKm } = await import('@oneandlab/shared-utils')
    const vertices = ensureSixVertices(
      { lat, lng },
      coverageVertices.value,
      coverageHalfSideKm.value,
    )
    const bounds = toPolygonPayload(vertices)
    const reach = maxVertexDistanceKm({ lat, lng }, vertices)
    coverageVertices.value = vertices
    coverageBounds.value = bounds
    coverageHalfSideKm.value = reach
    const body: Record<string, unknown> = {
      center_lat: lat,
      center_lng: lng,
      radius_km: reach,
      zone_type: 'polygon',
      bounds_json: bounds,
    }
    if (effectiveUserId.value && effectiveUserId.value !== user.value?.id) {
      body.owner_id = effectiveUserId.value
    }
    const response = await apiFetch('/coverage-zones', {
      method: coverageZone.value ? 'PUT' : 'POST',
      body,
    })
    if (response.success) {
      if (!fromSaveAll) {
        toast.add({
          title: 'Zone enregistrée',
          description: `Polygone d'environ ${Math.round(reach)} km du centre au sommet le plus loin.`,
          color: 'green',
        })
      }
      await loadCoverage()
      return true
    }
    toast.add({ title: 'Limite de votre offre', description: response.error || "Impossible d'enregistrer", color: 'red' })
    return false
  } catch (err: unknown) {
    toast.add({ title: 'Erreur', description: apiErrorMessage(err, coverageZoneSaveErrorMessage, 'Une erreur est survenue'), color: 'red' })
    return false
  } finally {
    if (!fromSaveAll) savingCoverage.value = false
  }
}

function generatePublicSlug() {
  const u = user.value
  const pf = profileForm.value
  if (isSubaccount.value || isDisplayedProfileLab.value) {
    const name = (pf.name || u?.company_name || pf.first_name || u?.first_name || '').toString()
    publicProfileForm.value.public_slug = name
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s-]/g, '')
      .replace(/\s+/g, '-')
      .replace(/-+/g, '-')
      .trim() || 'profil'
  } else {
    const first = (pf.first_name || u?.first_name || '').toString()
    const last = (pf.last_name || u?.last_name || '').toString()
    publicProfileForm.value.public_slug = `${first}-${last}`
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s-]/g, '')
      .replace(/\s+/g, '-')
      .replace(/-+/g, '-')
      .trim() || 'profil'
  }
}

async function savePublicProfile(fromSaveAll = false): Promise<boolean> {
  if (!user.value?.id) return false
  if (!fromSaveAll) savingPublicProfile.value = true
  let saved = false
  try {
    const body: Record<string, unknown> = {
      is_public_profile_enabled: publicProfileForm.value.is_public_profile_enabled,
      public_slug: publicProfileForm.value.public_slug || null,
      profile_image_url: publicProfileForm.value.profile_image_url || null,
      cover_image_url: publicProfileForm.value.cover_image_url || null,
      biography: publicProfileForm.value.biography || null,
    }
    if (hasPublicProfile.value) {
      body.website_url = publicProfileForm.value.website_url || null
      body.opening_hours = publicProfileForm.value.opening_hours || null
      const sl = publicProfileForm.value.social_links
      body.social_links = sl && (sl.facebook || sl.linkedin || sl.instagram) ? sl : null
      body.years_experience = publicProfileForm.value.years_experience || null
      const baseCodes = (publicProfileForm.value.nurse_qualifications || []).filter((c: string) => c !== 'AUTRE' && !String(c).startsWith('AUTRE:'))
      const customLabels = otherFormationsList.value.filter(Boolean)
      const hasOtherChecked = publicProfileForm.value.nurse_qualifications?.includes('AUTRE') || customLabels.length > 0
      const builtQualifications = customLabels.length
        ? [...baseCodes, ...customLabels.map((l) => `AUTRE:${l}`)]
        : hasOtherChecked
          ? [...baseCodes, 'AUTRE']
          : baseCodes.length
            ? baseCodes
            : null
      body.nurse_qualifications = builtQualifications?.length ? builtQualifications : null
    }
    const targetId = effectiveUserId.value
    if (!targetId) return false
    const response = await apiFetch(`/users/${targetId}`, {
      method: 'PUT',
      body,
    })
    if (response.success) {
      saved = true
      if (!fromSaveAll) {
        const enabled = publicProfileForm.value.is_public_profile_enabled
        toast.add({
          title: enabled ? 'Profil public activé' : 'Profil public désactivé',
          description: enabled ? 'Votre fiche est visible sur Cary.' : 'Votre fiche n’est plus visible.',
          color: 'green',
        })
      }
      if (!editingUserId.value) await fetchCurrentUser()
    } else {
      toast.add({ title: 'Erreur', description: response.error || 'Impossible d\'enregistrer', color: 'red' })
    }
  } catch (err: any) {
    toast.add({ title: 'Erreur', description: err.message || 'Une erreur est survenue', color: 'red' })
  } finally {
    if (!fromSaveAll) savingPublicProfile.value = false
  }
  return saved
}

// ============================
// Catégories nurse
// ============================

const loadCategoryPreferences = async () => {
  loadingCategories.value = true
  try {
    let url: string
    if (isAdmin.value && editingUserId.value) {
      if (isNurse.value) url = `/users/${editingUserId.value}/nurse-category-preferences`
      else if (isDisplayedProfileLab.value) url = `/users/${editingUserId.value}/lab-category-preferences`
      else { loadingCategories.value = false; return }
    } else if (isNurse.value) {
      url = '/nurse-category-preferences'
    } else if (isDisplayedProfileLab.value || isSubaccount.value) {
      url = '/lab-category-preferences'
    } else {
      loadingCategories.value = false
      return
    }
    const response = await apiFetch(url, { method: 'GET' })
    if (response.success && response.data) {
      categoryPreferences.value = response.data.map((pref: any) => ({
        ...pref,
        category_id: pref.category_id ?? pref.id,
        is_enabled: Boolean(pref.is_enabled),
      }))
    } else {
      categoryPreferences.value = []
    }
  } catch {
    categoryPreferences.value = []
  } finally {
    loadingCategories.value = false
  }
}

const updateCategoryPreference = async (categoryId: string, isEnabled: boolean) => {
  const preference = categoryPreferences.value.find(p => (p.category_id ?? p.id) === categoryId)
  if (!preference) return

  const oldValue = preference.is_enabled
  preference.is_enabled = isEnabled
  updatingCategories.value.add(categoryId)

  try {
    let response: any
    if (isAdmin.value && editingUserId.value) {
      const prefs = categoryPreferences.value.map((p: any) => ({
        category_id: p.category_id ?? p.id,
        is_enabled: !!p.is_enabled,
      }))
      const path = isNurse.value
        ? `/users/${editingUserId.value}/nurse-category-preferences`
        : `/users/${editingUserId.value}/lab-category-preferences`
      response = await apiFetch(path, { method: 'PUT', body: { preferences: prefs } })
    } else if (isDisplayedProfileLab.value || isSubaccount.value) {
      response = await apiFetch('/lab-category-preferences', {
        method: 'PUT',
        body: { category_id: categoryId, is_enabled: isEnabled },
      })
    } else {
      response = await apiFetch('/nurse-category-preferences', {
        method: 'PUT',
        body: { category_id: categoryId, is_enabled: isEnabled },
      })
    }
    if (response?.success) {
      toast.add({ title: 'Préférence mise à jour', description: `"${preference.name}" ${isEnabled ? 'activé' : 'désactivé'}.`, color: 'green' })
    } else {
      preference.is_enabled = oldValue
      toast.add({ title: 'Erreur', description: response?.error || 'Impossible de mettre à jour', color: 'red' })
    }
  } catch (err: any) {
    preference.is_enabled = oldValue
    toast.add({ title: 'Erreur', description: err.message || 'Une erreur est survenue', color: 'red' })
  } finally {
    updatingCategories.value.delete(categoryId)
  }
}

// ============================
// Historique RDV
// ============================

const loadProfileAppointments = async () => {
  const request = ++appointmentsRequest
  const profile = profileRequest
  loadingAppointments.value = true
  appointmentsLoadError.value = ''
  profileAppointments.value = []
  try {
    const url = isAdmin.value && editingUserId.value
      ? `/appointments?user_id=${editingUserId.value}&limit=20`
      : '/appointments?limit=20'
    const res = await apiFetch<{ success: boolean; data?: any[] }>(url, { method: 'GET' })
    if (request !== appointmentsRequest || profile !== profileRequest) return
    if (res?.success && Array.isArray(res.data)) {
      profileAppointments.value = res.data
    } else {
      throw new Error('Impossible de charger les rendez-vous. Réessayez.')
    }
  } catch (err: any) {
    if (request === appointmentsRequest && profile === profileRequest) appointmentsLoadError.value = err.message || 'Impossible de charger les rendez-vous.'
  } finally {
    if (request === appointmentsRequest && profile === profileRequest) loadingAppointments.value = false
  }
}

// ============================
// Documents patient
// ============================

const loadDocuments = async () => {
  if (newPatientMode.value) return
  const request = ++documentsRequest
  const profile = profileRequest
  loadingDocuments.value = true
  documentsLoadError.value = ''
  documents.value = {}
  documentError.value = null
  try {
    const url =
      editingUserId.value &&
      (isProEditingPatient.value || (isAdmin.value && role.value === 'patient'))
        ? editingRelativeId.value
          ? `/patient-documents?user_id=${editingUserId.value}&relative_id=${encodeURIComponent(editingRelativeId.value)}`
          : `/patient-documents?user_id=${editingUserId.value}`
        : '/patient-documents'
    const response = await apiFetch(url, { method: 'GET' })
    if (request !== documentsRequest || profile !== profileRequest) return
    if (!response.success) {
      throw new Error(response.error || 'Impossible de charger les documents')
    }
    documents.value = {}
    if (response.data && Array.isArray(response.data)) {
      response.data.forEach((doc: any) => {
        if (!doc.document_type) return
        documents.value[doc.document_type] = doc
      })
    }
  } catch (err: any) {
    if (request === documentsRequest && profile === profileRequest) documentsLoadError.value = err.message || 'Erreur lors du chargement des documents'
  } finally {
    if (request === documentsRequest && profile === profileRequest) loadingDocuments.value = false
  }
}

function handleDocumentUpload(documentType: import('~/types/profile').DocumentType, file: File) {
  if (uploadingDocument.value === documentType) return
  void handleDocumentChange(documentType, file)
}

const handleDocumentChange = async (documentType: string, file: File | null) => {
  if (!file) return
  if (loading.value || profileLoadError.value || documentsLoadError.value) return
  if (uploadingDocument.value === documentType) return
  const profile = profileRequest

  // Création patient : stocker le fichier localement, upload après création
  if (newPatientMode.value) {
    pendingDocumentFiles.value[documentType] = file
    documents.value[documentType] = { file_name: file.name }
    documentError.value = null
    return
  }

  uploadingDocument.value = documentType
  documentError.value = null

  try {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('document_type', documentType)
    if ((isAdmin.value || isProEditingPatient.value) && editingUserId.value) {
      formData.append('user_id', editingUserId.value)
    }
    // Même cible que loadDocuments : l'admin qui consulte un proche (?userId=titulaire&relativeId=…) dépose chez le proche.
    if ((isEditingRelativeProfile.value || (isAdmin.value && editingUserId.value)) && editingRelativeId.value) {
      formData.append('relative_id', editingRelativeId.value)
    }

    const result = await apiFetch('/patient-documents/upload', { method: 'POST', body: formData })
    if (profile !== profileRequest) return

    if (result.success) {
      toast.add({ title: 'Document enregistré', description: 'Votre document a été enregistré avec succès.', color: 'green' })
      isResettingAfterUpload.value = documentType
      documentFiles.value[documentType] = null
      await new Promise(resolve => setTimeout(resolve, 500))
      if (profile !== profileRequest) return
      await loadDocuments()
      setTimeout(() => { if (profile === profileRequest) isResettingAfterUpload.value = null }, 100)
    } else {
      throw new Error(result.error || "Erreur lors de l'enregistrement")
    }
  } catch (err: any) {
    if (profile !== profileRequest) return
    documentError.value = err.message || "Erreur lors de l'enregistrement du document"
    toast.add({ title: 'Erreur', description: err.message || "Impossible d'enregistrer le document", color: 'red' })
  } finally {
    if (profile === profileRequest) uploadingDocument.value = null
    if (profile === profileRequest && isResettingAfterUpload.value === documentType) {
      setTimeout(() => { if (profile === profileRequest) isResettingAfterUpload.value = null }, 100)
    }
  }
}

async function downloadDocument(documentId: string, fileName?: string) {
  downloadingDocumentId.value = documentId
  try {
    const apiBase = useRuntimeConfig().public.apiBase || '/api'
    const token = localStorage.getItem('auth_token')
    const url = `${apiBase}/medical-documents/${documentId}/download?t=${Date.now()}`
    const response = await fetch(url, {
      method: 'GET',
      headers: { 'Authorization': `Bearer ${token}` },
      cache: 'no-store',
    })

    if (!response.ok) throw new Error('Erreur lors du téléchargement')

    const blob = await response.blob()
    const objectUrl = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = objectUrl
    a.download = fileName && fileName.trim() ? fileName : `document-${documentId}.pdf`
    document.body.appendChild(a)
    a.click()
    window.URL.revokeObjectURL(objectUrl)
    document.body.removeChild(a)

    toast.add({ title: 'Téléchargement', description: 'Le document est en cours de téléchargement.', color: 'green' })
  } catch (err: any) {
    toast.add({ title: 'Erreur', description: err.message || 'Impossible de télécharger le document', color: 'red' })
  } finally {
    downloadingDocumentId.value = null
  }
}

</script>
