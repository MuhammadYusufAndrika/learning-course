/** Tautan yang membuka WhatsApp dengan pesan yang sudah terisi. Pengunjung masih bisa mengubahnya. */
export function whatsappUrl(phone: string, message: string): string {
    return `https://wa.me/${phone.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`;
}
