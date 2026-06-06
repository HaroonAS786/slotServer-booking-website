# Quote Request Form Fields

## Primary Form Fields

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| Full Name | Text | Yes | Customer name |
| Email | Email | Yes | Confirmation and follow-up |
| Phone | Phone | Yes | Sales callback and WhatsApp |
| Preferred Contact Method | Select | Yes | Phone, Email, WhatsApp |
| Service Category | Select | Yes | Cleaning, HVAC, Plumbing, Lawn Care, etc. |
| Service Needed | Text/select | Yes | Specific service |
| Property/Location Type | Select | No | Home, apartment, office, clinic, salon, commercial |
| Address or Area | Text | Yes | City/neighborhood is enough for early-stage quote |
| Preferred Date | Date | No | Helps convert into booking |
| Preferred Time Window | Select | No | Morning, afternoon, evening |
| Urgency | Select | Yes | Standard, same-week, urgent |
| Budget Range | Select | No | Optional sales qualification |
| Job Details | Textarea | Yes | Customer describes the job |
| Upload Photos | File | No | Useful for cleaning, repairs, lawn, pest control |
| Consent Checkbox | Checkbox | Yes | Privacy/contact consent |

## Hidden Fields

- Source page URL
- Service page title
- UTM campaign
- UTM source
- UTM medium
- Referrer

## Form Confirmation Message

Thanks. We received your request and will review the details shortly. A service coordinator will contact you with next steps, availability, and pricing.

## Lead Routing

- Cleaning and home services: route to operations inbox.
- HVAC/plumbing/repair: route to dispatch or emergency team.
- Salon/clinic/consulting: route to front desk or assigned provider.
- High-value jobs: route to sales manager.

## Follow-Up Automation

1. Instant confirmation email.
2. Internal notification to service team.
3. Follow-up SMS/WhatsApp for urgent requests.
4. Reminder if quote not answered within 24 hours.
5. Review request after completed service.

