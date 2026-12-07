interface InvoiceResource {
  id: string
  number: string | null
  total: number
  total_formatted: string
  currency: string
  status: 'draft' | 'open' | 'paid' | 'uncollectible' | 'void' | null
  billing_reason: string | null
  invoice_url: string | null
  created_at: string | null
}
