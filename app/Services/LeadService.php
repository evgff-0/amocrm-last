<?php

namespace App\Services;

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Collections\CustomFieldsValuesCollection;
use AmoCRM\Models\LeadModel;
use AmoCRM\Models\CustomFieldsValues\TextCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\NumericCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\DateCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\SelectCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\TextCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\NumericCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\DateCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\SelectCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueModels\TextCustomFieldValueModel;
use AmoCRM\Models\CustomFieldsValues\ValueModels\NumericCustomFieldValueModel;
use AmoCRM\Models\CustomFieldsValues\ValueModels\DateCustomFieldValueModel;
use AmoCRM\Models\CustomFieldsValues\ValueModels\SelectCustomFieldValueModel;
use AmoCRM\Exceptions\AmoCRMApiException;

class LeadService
{
    private AmoCRMApiClient $client;
    private array $config;

    public function __construct(AmoCRMApiClient $client, array $config)
    {
        $this->client = $client;
        $this->config = $config;
    }

    public function createLeadWithRelations(array $leadData): int
    {
        $this->validateLeadData($leadData);

        try {
            $company = $this->getCompany();
            $contact = $this->getContact();

            $lead = new LeadModel();
            $lead
                ->setName($leadData['name'])
                ->setResponsibleUserId((int) $leadData['responsible_user_id'])
                ->setPrice((int) ($leadData['price'] ?? 0));

            $customFields = $this->createCustomFields($leadData);
            if (!$customFields->isEmpty()) {
                $lead->setCustomFieldsValues($customFields);
            }

            if ($company) {
                $lead->setCompany($company);
            }

            $createdLead = $this->client->leads()->addOne($lead);

            if (!$createdLead) {
                throw new \RuntimeException('Не удалось создать сделку');
            }

            $leadId = $createdLead->getId();

            if ($contact) {
                $this->linkLeadToContact($leadId, $contact->getId());
            }

            return $leadId;

        } catch (AmoCRMApiException $e) {
            throw new \RuntimeException(
                'Ошибка amoCRM при создании сделки: ' . $e->getMessage()
            );
        }
    }

    public function updateLeadWithCurrentDate(int $leadId): void
    {
        try {
            $lead = $this->client->leads()->getOne($leadId, ['custom_fields']);
            $customFields = $lead->getCustomFieldsValues() ?? new CustomFieldsValuesCollection();

            $this->updateTextField($customFields, date('c'));
            $this->updateNumericField($customFields, time());
            $this->updateDateField($customFields, strtotime(date('Y-m-d H:i:s')));

            $lead->setCustomFieldsValues($customFields);
            $this->client->leads()->updateOne($lead);

        } catch (AmoCRMApiException $e) {
            throw new \RuntimeException(
                'Ошибка amoCRM при обновлении сделки: ' . $e->getMessage()
            );
        }
    }

    public function getCustomFieldValue(int $leadId, int $fieldId)
    {
        try {
            $lead = $this->client->leads()->getOne($leadId, ['custom_fields']);
            $customFields = $lead->getCustomFieldsValues();

            if (!$customFields) {
                return null;
            }

            $field = $customFields->getBy('fieldId', $fieldId);

            if (!$field || $field->getValues()->isEmpty()) {
                return null;
            }

            $value = $field->getValues()->first()->getValue();

            if ($fieldId == $this->config['custom_fields']['date'] && is_numeric($value)) {
                return (int) $value;
            }

            return $value;

        } catch (AmoCRMApiException $e) {
            return null;
        }
    }

    public function calculateSum(int $leadId, int $fieldAId, int $fieldBId, int $sumFieldId): void
    {
        try {
            $lead = $this->client->leads()->getOne($leadId, ['custom_fields']);
            $customFields = $lead->getCustomFieldsValues() ?? new CustomFieldsValuesCollection();

            $valueA = $this->getFieldValue($customFields, $fieldAId);
            $valueB = $this->getFieldValue($customFields, $fieldBId);

            if ($valueA === null || $valueB === null) {
                throw new \RuntimeException('Одно из полей не заполнено');
            }

            if (!is_numeric($valueA) || !is_numeric($valueB)) {
                throw new \RuntimeException('Поля должны содержать числовые значения');
            }

            $sum = (float) $valueA + (float) $valueB;

            $this->updateNumericFieldById($customFields, $sumFieldId, (int) $sum);

            $lead->setCustomFieldsValues($customFields);
            $this->client->leads()->updateOne($lead);

        } catch (AmoCRMApiException $e) {
            throw new \RuntimeException(
                'Ошибка amoCRM при вычислении суммы: ' . $e->getMessage()
            );
        }
    }

    private function getCompany(): ?\AmoCRM\Models\CompanyModel
    {
        $companyId = $this->config['amoCRM']['company_id'] ?? 0;

        if ($companyId <= 0) {
            return null;
        }

        try {
            return $this->client->companies()->getOne($companyId);
        } catch (AmoCRMApiException) {
            return null;
        }
    }

    private function getContact(): ?\AmoCRM\Models\ContactModel
    {
        $contactId = $this->config['amoCRM']['contact_id'] ?? 0;

        if ($contactId <= 0) {
            return null;
        }

        try {
            return $this->client->contacts()->getOne($contactId);
        } catch (AmoCRMApiException) {
            return null;
        }
    }

    private function linkLeadToContact(int $leadId, int $contactId): void
    {
        try {
            $contact = $this->client->contacts()->getOne($contactId, ['leads']);
            $leadsCollection = $contact->getLeads() ?? new \AmoCRM\Collections\Leads\LeadsCollection();

            $leadToLink = new LeadModel();
            $leadToLink->setId($leadId);
            $leadsCollection->add($leadToLink);

            $contact->setLeads($leadsCollection);
            $this->client->contacts()->updateOne($contact);

        } catch (AmoCRMApiException) {
        }
    }

    private function validateLeadData(array $data): void
    {
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Не указано название сделки');
        }

        if (empty($data['responsible_user_id'])) {
            throw new \InvalidArgumentException('Не указан ответственный');
        }
    }

    private function createCustomFields(array $data): CustomFieldsValuesCollection
    {
        $customFields = new CustomFieldsValuesCollection();
        $fieldsConfig = $this->config['custom_fields'];

        $this->addTextField($customFields, $data['text_value'] ?? null, $fieldsConfig['text']);
        $this->addNumericField($customFields, $data['numeric_value'] ?? null, $fieldsConfig['numeric']);
        $this->addNumericField($customFields, $data['numeric2_value'] ?? null, $fieldsConfig['numeric2']);
        $this->addDateField($customFields, $data['date_value'] ?? null, $fieldsConfig['date']);
        $this->addSelectField($customFields, $data['select_value'] ?? null, $fieldsConfig['select']);

        return $customFields;
    }

    private function addTextField(CustomFieldsValuesCollection $collection, ?string $value, int $fieldId): void
    {
        if ($value === null) {
            return;
        }

        $field = new TextCustomFieldValuesModel();
        $field->setFieldId($fieldId);

        $valueCollection = new TextCustomFieldValueCollection();
        $valueModel = new TextCustomFieldValueModel();
        $valueModel->setValue($value);
        $valueCollection->add($valueModel);

        $field->setValues($valueCollection);
        $collection->add($field);
    }

    private function addNumericField(CustomFieldsValuesCollection $collection, $value, int $fieldId): void
    {
        if ($value === null) {
            return;
        }

        $field = new NumericCustomFieldValuesModel();
        $field->setFieldId($fieldId);

        $valueCollection = new NumericCustomFieldValueCollection();
        $valueModel = new NumericCustomFieldValueModel();
        $valueModel->setValue((int) $value);
        $valueCollection->add($valueModel);

        $field->setValues($valueCollection);
        $collection->add($field);
    }

    private function addDateField(CustomFieldsValuesCollection $collection, $value, int $fieldId): void
    {
        if ($value === null) {
            return;
        }

        $field = new DateCustomFieldValuesModel();
        $field->setFieldId($fieldId);

        $valueCollection = new DateCustomFieldValueCollection();
        $valueModel = new DateCustomFieldValueModel();
        $valueModel->setValue((int) $value);
        $valueCollection->add($valueModel);

        $field->setValues($valueCollection);
        $collection->add($field);
    }

    private function addSelectField(CustomFieldsValuesCollection $collection, ?string $value, int $fieldId): void
    {
        if ($value === null) {
            return;
        }

        $field = new SelectCustomFieldValuesModel();
        $field->setFieldId($fieldId);

        $valueCollection = new SelectCustomFieldValueCollection();
        $valueModel = new SelectCustomFieldValueModel();
        $valueModel->setValue($value);
        $valueCollection->add($valueModel);

        $field->setValues($valueCollection);
        $collection->add($field);
    }

    private function updateTextField(CustomFieldsValuesCollection $customFields, string $value): void
    {
        $this->updateField(
            $customFields,
            $this->config['custom_fields']['text'],
            TextCustomFieldValuesModel::class,
            TextCustomFieldValueCollection::class,
            TextCustomFieldValueModel::class,
            $value
        );
    }

    private function updateNumericField(CustomFieldsValuesCollection $customFields, int $value): void
    {
        $this->updateField(
            $customFields,
            $this->config['custom_fields']['numeric'],
            NumericCustomFieldValuesModel::class,
            NumericCustomFieldValueCollection::class,
            NumericCustomFieldValueModel::class,
            $value
        );
    }

    private function updateDateField(CustomFieldsValuesCollection $customFields, int $value): void
    {
        $this->updateField(
            $customFields,
            $this->config['custom_fields']['date'],
            DateCustomFieldValuesModel::class,
            DateCustomFieldValueCollection::class,
            DateCustomFieldValueModel::class,
            $value
        );
    }

    private function updateNumericFieldById(CustomFieldsValuesCollection $customFields, int $fieldId, int $value): void
    {
        $this->updateField(
            $customFields,
            $fieldId,
            NumericCustomFieldValuesModel::class,
            NumericCustomFieldValueCollection::class,
            NumericCustomFieldValueModel::class,
            $value
        );
    }

    private function updateField(
        CustomFieldsValuesCollection $customFields,
        int $fieldId,
        string $fieldClass,
        string $collectionClass,
        string $valueModelClass,
                                     $value
    ): void {
        $field = $customFields->getBy('fieldId', $fieldId);

        if (!$field) {
            $field = new $fieldClass();
            $field->setFieldId($fieldId);
            $customFields->add($field);
        }

        $valueCollection = new $collectionClass();
        $valueModel = new $valueModelClass();
        $valueModel->setValue($value);
        $valueCollection->add($valueModel);

        $field->setValues($valueCollection);
    }

    private function getFieldValue(CustomFieldsValuesCollection $customFields, int $fieldId)
    {
        $field = $customFields->getBy('fieldId', $fieldId);

        if (!$field || $field->getValues()->isEmpty()) {
            return null;
        }

        return $field->getValues()->first()->getValue();
    }
}
