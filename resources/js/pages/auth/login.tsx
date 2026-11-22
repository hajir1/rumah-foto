import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const input =
    'mt-1.5 h-12 w-full rounded-[10px] border border-brand/30 bg-white px-4 font-medium focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <main className="grid min-h-screen place-items-center bg-cream px-4 text-brand">
            <Head title="Masuk admin" />
            <form onSubmit={submit} className="w-full max-w-sm rounded-[10px] bg-white p-6 shadow-sm ring-1 ring-brand/10 sm:p-8" noValidate>
                <img src="/images/logo.webp" alt="Rumah Foto" className="mx-auto h-16 w-auto rounded-md bg-brand p-2" />
                <h1 className="mt-5 text-center text-2xl font-bold">Masuk panel admin</h1>
                <div className="mt-6">
                    <label htmlFor="email" className="font-bold">
                        Email
                    </label>
                    <input id="email" type="email" autoComplete="username" className={input} value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} autoFocus />
                    {form.errors.email && (
                        <p className="mt-1 text-sm font-medium text-red-700" role="alert">
                            {form.errors.email}
                        </p>
                    )}
                </div>
                <div className="mt-4">
                    <label htmlFor="password" className="font-bold">
                        Kata sandi
                    </label>
                    <input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        className={input}
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                    />
                    {form.errors.password && (
                        <p className="mt-1 text-sm font-medium text-red-700" role="alert">
                            {form.errors.password}
                        </p>
                    )}
                </div>
                <label className="mt-4 flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" className="accent-[#764b28]" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} />
                    Ingat saya
                </label>
                <button type="submit" disabled={form.processing} className="mt-6 h-12 w-full rounded-[10px] bg-brand font-bold text-white hover:bg-brand-light disabled:opacity-50">
                    {form.processing ? 'Memproses…' : 'Masuk'}
                </button>
            </form>
        </main>
    );
}
