<script>
    function InquiriesTable(initialTab = 'inbox') {
        return {
            rows: [],
            pagination: {
                current_page: 1,
                last_page: 1,
                total: 0,
                from: 0,
                to: 0
            },

            stats: {
                inbox_count: 0,
                spam_count: 0,
                new_inquiry: 0,
                read_inquiry: 0
            },

            tab: initialTab,
            search: '',
            sort: 'created_at',
            direction: 'desc',
            page: 1,
            filter: 'all',

            init() {
                this.$watch('search', () => {
                    this.page = 1
                    this.load()
                    this.loadStats()
                })

                this.load()
                this.loadStats()
            },

            async load() {
                try {
                    const params = new URLSearchParams({
                        tab: this.tab,
                        search: this.search,
                        sort: this.sort,
                        direction: this.direction,
                        page: this.page,
                        filter: this.filter
                    })

                    const res = await fetch(`/cpl-admin/inquiries-data?${params}`)
                    if (!res.ok) {
                        throw new Error(`Request failed with status ${res.status}`)
                    }

                    const data = await res.json()
                    this.rows = data.rows ?? []
                    this.pagination = data.pagination ?? this.pagination
                } catch (error) {
                    console.error('Error Loading Inquiries:', error)
                }
            },

            setFilter(filterValue) {
                const nextFilter = this.filter === filterValue ? 'all' : filterValue
                this.filter = nextFilter
                this.page = 1
                this.load()
            },

            async loadStats() {
                const res = await fetch('/cpl-admin/inquiry-stats')
                if (res.ok) {
                    this.stats = await res.json()
                }
            },

            async markAsSpam(id) {
                await this.sendPatchAction(`/cpl-admin/inquiries/${id}/mark-spam`, 'Pesan dipindahkan ke Spam.')
            },

            async restoreInquiry(id) {
                await this.sendPatchAction(`/cpl-admin/inquiries/${id}/restore`, 'Pesan dipulihkan ke Inbox Utama.')
            },

            async sendPatchAction(url, fallbackMessage) {
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        }
                    })

                    if (!res.ok) {
                        throw new Error(`Action failed with status ${res.status}`)
                    }

                    const data = await res.json()
                    await Promise.all([this.load(), this.loadStats()])

                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: data.message || fallbackMessage
                    }))
                } catch (error) {
                    console.error(error)
                }
            },

            changeSort(field) {
                if (this.sort === field) {
                    this.direction = this.direction === 'asc' ? 'desc' : 'asc'
                } else {
                    this.sort = field
                    this.direction = 'asc'
                }

                this.page = 1
                this.load()
                this.loadStats()
            },

            goTo(page) {
                const lastPage = this.pagination.last_page ?? 1
                if (!page || page < 1 || page > lastPage || page === this.pagination.current_page) {
                    return
                }

                this.page = page
                this.load()
                this.loadStats()
            }
        }
    }
</script>
