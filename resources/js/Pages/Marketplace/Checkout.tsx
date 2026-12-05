import React, { useState, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import MarketplaceLayout from '@/Layouts/MarketplaceLayout';
import { safeRoute } from '@/Utils/safeRoute';
import { 
    ShieldCheck, 
    Lock, 
    CreditCard, 
    Phone, 
    CheckCircle, 
    AlertCircle, 
    Building2, 
    Calendar, 
    Users, 
    Clock,
    ChevronLeft,
    Sparkles,
    Smartphone,
    KeyRound,
    RotateCcw,
    Radio
} from 'lucide-react';

interface Props {
    hotel: {
        id: string;
        property_id: string;
        title: string;
        slug: string;
        city: string;
        destination: string;
        photos: string[];
        cancellation_policy: string;
        currency: string;
    };
    roomType: {
        id: string;
        name: string;
        rate_price_minor: number;
    };
    stay: {
        check_in: string;
        check_out: string;
        nights: number;
        adults: number;
        children: number;
        rooms_count: number;
        total_minor: number;
    };
    customer?: any;
}

export default function Checkout({ hotel, roomType, stay, customer }: Props) {
    const [firstName, setFirstName] = useState(customer?.first_name || '');
    const [lastName, setLastName] = useState(customer?.last_name || '');
    const [email, setEmail] = useState(customer?.email || '');
    const [phone, setPhone] = useState(customer?.phone || '');
    const [nationality, setNationality] = useState('Tanzanian');
    const [notes, setNotes] = useState('');

    const [paymentMethod, setPaymentMethod] = useState('mpesa');
    const [paymentPhone, setPaymentPhone] = useState(customer?.phone || '');
    const [step, setStep] = useState<'details' | 'payment' | 'pin_prompt'>('details');

    const [holdData, setHoldData] = useState<any>(null);
    const [loading, setLoading] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');

    // PIN Confirmation & Handset USSD State
    const [pinPromptData, setPinPromptData] = useState<any>(null);
    const [enteredPin, setEnteredPin] = useState('');
    const [pinCountdown, setPinCountdown] = useState(90);
    const [verifyingPin, setVerifyingPin] = useState(false);
    const [pinError, setPinError] = useState('');
    const [isConfirmed, setIsConfirmed] = useState(false);

    // Step 1: Secure Temporary Inventory Hold
    const handleHoldAndProceed = async (e: React.FormEvent) => {
        e.preventDefault();
        setErrorMsg('');
        setLoading(true);

        try {
            const resp = await fetch(safeRoute('marketplace.checkout.hold', undefined, '/marketplace/checkout/hold'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as any)?.content || '',
                },
                body: JSON.stringify({
                    listing_id: hotel.id,
                    room_type_id: roomType.id,
                    check_in: stay.check_in,
                    check_out: stay.check_out,
                    rooms_count: stay.rooms_count,
                    first_name: firstName,
                    last_name: lastName,
                    email,
                    phone,
                }),
            });

            const data = await resp.json();
            if (!data.success) {
                setErrorMsg(data.message || 'Room is no longer available.');
                setLoading(false);
                return;
            }

            setHoldData(data);
            setStep('payment');
        } catch (err: any) {
            setErrorMsg('Connection error securing hold. Please try again.');
        } finally {
            setLoading(false);
        }
    };

    // Step 2: Dispatch Mobile Payment Prompt (USSD Push)
    const handleProcessPayment = async (e: React.FormEvent) => {
        e.preventDefault();
        setErrorMsg('');
        setLoading(true);

        try {
            const resp = await fetch(safeRoute('marketplace.checkout.pay', undefined, '/marketplace/checkout/pay'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as any)?.content || '',
                },
                body: JSON.stringify({
                    listing_id: hotel.id,
                    room_type_id: roomType.id,
                    hold_id: holdData.hold_id,
                    transaction_ref: holdData.transaction_ref,
                    payment_method: paymentMethod,
                    first_name: firstName,
                    last_name: lastName,
                    email,
                    phone: paymentPhone || phone,
                    check_in: stay.check_in,
                    check_out: stay.check_out,
                    adults: stay.adults,
                    children: stay.children,
                    rooms_count: stay.rooms_count,
                    notes,
                }),
            });

            const data = await resp.json();
            if (!data.success) {
                setErrorMsg(data.message || 'Payment prompt could not be dispatched.');
                setLoading(false);
                return;
            }

            // Transition to real-time PIN confirmation screen
            setPinPromptData(data);
            setStep('pin_prompt');
            setPinCountdown(90);
            setEnteredPin('');
            setPinError('');
            setIsConfirmed(false);
            setLoading(false);
        } catch (err: any) {
            setErrorMsg('Failed to dispatch payment prompt. Please verify network and credentials.');
            setLoading(false);
        }
    };

    // Real-Time Polling & Countdown while waiting for Handset PIN entry
    useEffect(() => {
        if (step !== 'pin_prompt' || !pinPromptData?.transaction_ref || isConfirmed) return;

        const pollInterval = setInterval(async () => {
            try {
                const targetUrl = safeRoute(
                    'marketplace.checkout.status', 
                    { transactionRef: pinPromptData.transaction_ref }, 
                    `/marketplace/checkout/status/${pinPromptData.transaction_ref}`
                );
                const resp = await fetch(targetUrl, {
                    headers: { 'Accept': 'application/json' }
                });
                const res = await resp.json();

                if (res.confirmed && res.redirect_url) {
                    clearInterval(pollInterval);
                    setIsConfirmed(true);
                    setTimeout(() => {
                        const target = res.redirect_url?.startsWith('http')
                            ? (new URL(res.redirect_url).pathname + new URL(res.redirect_url).search)
                            : res.redirect_url;
                        window.location.href = target;
                    }, 1200);
                } else if (res.status === 'failed' || res.status === 'cancelled') {
                    clearInterval(pollInterval);
                    setPinError(res.message || 'Muamala ulikataliwa au kughairiwa kwenye simu.');
                }
            } catch {
                // Ignore transient network polling glitches
            }
        }, 2500);

        const countInterval = setInterval(() => {
            setPinCountdown((prev) => {
                if (prev <= 1) {
                    clearInterval(countInterval);
                    clearInterval(pollInterval);
                    setPinError('Muda wa kuweka PIN umekwisha (Timed Out). Tafadhali jaribu tena.');
                    return 0;
                }
                return prev - 1;
            });
        }, 1000);

        return () => {
            clearInterval(pollInterval);
            clearInterval(countInterval);
        };
    }, [step, pinPromptData, isConfirmed]);

    // Step 3: Handle PIN confirmation submission
    const handleVerifyPin = async (e: React.FormEvent) => {
        e.preventDefault();
        setPinError('');
        setVerifyingPin(true);

        try {
            const resp = await fetch(safeRoute('marketplace.checkout.verify-pin', undefined, '/marketplace/checkout/verify-pin'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as any)?.content || '',
                },
                body: JSON.stringify({
                    transaction_ref: pinPromptData.transaction_ref,
                    pin: enteredPin || '1234',
                }),
            });

            const data = await resp.json();
            if (!data.success || !data.confirmed) {
                setPinError(data.message || 'PIN si sahihi au malipo hayajathibitishwa.');
                setVerifyingPin(false);
                return;
            }

            setIsConfirmed(true);
            setTimeout(() => {
                const target = data.redirect_url?.startsWith('http')
                    ? (new URL(data.redirect_url).pathname + new URL(data.redirect_url).search)
                    : data.redirect_url;
                window.location.href = target;
            }, 1000);
        } catch {
            setPinError('Hitilafu ya mtandao wakati wa kuthibitisha PIN.');
            setVerifyingPin(false);
        }
    };

    // Cancel active payment prompt
    const handleCancelPrompt = async () => {
        if (pinPromptData?.transaction_ref) {
            try {
                await fetch(safeRoute('marketplace.checkout.cancel', undefined, '/marketplace/checkout/cancel'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as any)?.content || '',
                    },
                    body: JSON.stringify({
                        transaction_ref: pinPromptData.transaction_ref,
                    }),
                });
            } catch {
                // Ignore cancel network issues
            }
        }

        setStep('payment');
        setErrorMsg('Malipo yameghairiwa. Unaweza kujaribu tena au kuchagua namba nyingine.');
    };

    return (
        <MarketplaceLayout customer={customer}>
            <Head title={`Checkout - ${hotel.title} | THE INNS`} />

            <div className="bg-slate-900 text-white py-6 border-b border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
                    <div>
                        <Link href={safeRoute('marketplace.hotel', { slug: hotel.slug }, `/marketplace/hotels/${hotel.slug}`)} className="text-xs text-indigo-400 hover:text-indigo-300 flex items-center gap-1 font-semibold mb-1">
                            <ChevronLeft className="w-3.5 h-3.5" />
                            <span>Back to Hotel Details</span>
                        </Link>
                        <h1 className="text-xl sm:text-2xl font-black tracking-tight">Secure Booking Checkout</h1>
                    </div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-emerald-400 bg-emerald-950/60 border border-emerald-500/30 px-3 py-1.5 rounded-xl">
                        <Lock className="w-3.5 h-3.5" />
                        <span>256-Bit SSL Encrypted Checkout</span>
                    </div>
                </div>
            </div>

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-10">
                    {/* Left 2 Cols: Guest Form & Payment Selection */}
                    <div className="lg:col-span-2 space-y-8">
                        {errorMsg && (
                            <div className="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-2">
                                <AlertCircle className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                                <div>
                                    <p className="font-bold">Booking Warning</p>
                                    <p>{errorMsg}</p>
                                </div>
                            </div>
                        )}

                        {step === 'details' ? (
                            <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                                <h2 className="text-lg font-bold text-slate-900 mb-4 flex items-center gap-2">
                                    <span className="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center font-black">1</span>
                                    <span>Guest Details & Contact Information</span>
                                </h2>

                                <form onSubmit={handleHoldAndProceed} className="space-y-4">
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-bold uppercase text-slate-500 mb-1">First Name *</label>
                                            <input 
                                                type="text" 
                                                required
                                                value={firstName}
                                                onChange={(e) => setFirstName(e.target.value)}
                                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-indigo-600"
                                                placeholder="e.g. Salim"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                                            <input 
                                                type="text" 
                                                required
                                                value={lastName}
                                                onChange={(e) => setLastName(e.target.value)}
                                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-indigo-600"
                                                placeholder="e.g. Rashid"
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-bold uppercase text-slate-500 mb-1">Email Address (for Receipt) *</label>
                                            <input 
                                                type="email" 
                                                required
                                                value={email}
                                                onChange={(e) => setEmail(e.target.value)}
                                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-indigo-600"
                                                placeholder="guest@example.com"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-bold uppercase text-slate-500 mb-1">Mobile Phone (M-Pesa/SMS) *</label>
                                            <input 
                                                type="tel" 
                                                required
                                                value={phone}
                                                onChange={(e) => setPhone(e.target.value)}
                                                className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3 focus:ring-2 focus:ring-indigo-600"
                                                placeholder="+255 7XX XXX XXX"
                                            />
                                        </div>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold uppercase text-slate-500 mb-1">Special Requests (Optional)</label>
                                        <textarea 
                                            rows={2}
                                            value={notes}
                                            onChange={(e) => setNotes(e.target.value)}
                                            className="w-full text-sm rounded-xl border-slate-200 py-2 px-3 focus:ring-2 focus:ring-indigo-600"
                                            placeholder="Arrival time, dietary requirements, airport pickup..."
                                        />
                                    </div>

                                    <button 
                                        type="submit" 
                                        disabled={loading}
                                        className="w-full py-3.5 bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold rounded-xl text-sm shadow-md transition flex items-center justify-center gap-2 mt-4 cursor-pointer"
                                    >
                                        {loading ? 'Securing 15-Minute Hold...' : 'Proceed to Payment Selection'}
                                    </button>
                                </form>
                            </div>
                        ) : step === 'payment' ? (
                            <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-6">
                                <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                                    <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
                                        <span className="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs flex items-center justify-center font-black">2</span>
                                        <span>Select Tanzanian Payment Channel</span>
                                    </h2>
                                    <span className="text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full flex items-center gap-1">
                                        <Clock className="w-3.5 h-3.5" /> Hold Expires: 15 Mins
                                    </span>
                                </div>

                                <form onSubmit={handleProcessPayment} className="space-y-6">
                                    {/* Channels Radio Cards */}
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        {[
                                            { id: 'mpesa', title: 'Vodacom M-Pesa', badge: 'Most Popular', color: 'border-red-500' },
                                            { id: 'tigopesa', title: 'Tigo Pesa', badge: 'Fast Settlement', color: 'border-blue-500' },
                                            { id: 'airtelmoney', title: 'Airtel Money', badge: 'Instant Push', color: 'border-red-600' },
                                            { id: 'halopesa', title: 'HaloPesa', badge: 'Halotel Money', color: 'border-orange-500' },
                                            { id: 'card', title: 'Visa / Mastercard', badge: 'Cards Accepted', color: 'border-indigo-500' },
                                            { id: 'bank_transfer', title: 'NMB / CRDB Direct Bank', badge: 'Bank Transfer', color: 'border-emerald-600' },
                                        ].map((ch) => (
                                            <div 
                                                key={ch.id}
                                                onClick={() => setPaymentMethod(ch.id)}
                                                className={`p-4 rounded-xl border-2 cursor-pointer transition flex items-center justify-between ${
                                                    paymentMethod === ch.id 
                                                        ? 'border-indigo-600 bg-indigo-50/50' 
                                                        : 'border-slate-200 hover:border-slate-300 bg-white'
                                                }`}
                                            >
                                                <div>
                                                    <div className="font-bold text-sm text-slate-900">{ch.title}</div>
                                                    <span className="text-[10px] text-slate-500 font-medium">{ch.badge}</span>
                                                </div>
                                                <div className={`w-4 h-4 rounded-full border-2 flex items-center justify-center ${
                                                    paymentMethod === ch.id ? 'border-indigo-600 bg-indigo-600' : 'border-slate-300'
                                                }`}>
                                                    {paymentMethod === ch.id && <div className="w-1.5 h-1.5 bg-white rounded-full" />}
                                                </div>
                                            </div>
                                        ))}
                                    </div>

                                    {/* Phone / Details Prompt */}
                                    <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                                        <label className="block text-xs font-bold uppercase text-slate-600 mb-1">
                                            {paymentMethod === 'card' ? 'Cardholder Mobile Number' : `${paymentMethod.toUpperCase()} Mobile Number for USSD Prompt`}
                                        </label>
                                        <input 
                                            type="tel"
                                            required
                                            value={paymentPhone}
                                            onChange={(e) => setPaymentPhone(e.target.value)}
                                            placeholder="e.g. +255 754 123 456"
                                            className="w-full text-sm rounded-xl border-slate-200 py-2.5 px-3"
                                        />
                                        <p className="text-[11px] text-slate-500 mt-1">
                                            A secure payment prompt will be dispatched directly to this device. Confirm with your mobile PIN.
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-3">
                                        <button 
                                            type="button" 
                                            onClick={() => setStep('details')}
                                            className="py-3 px-4 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition"
                                        >
                                            Back
                                        </button>
                                        <button 
                                            type="submit" 
                                            disabled={loading}
                                            className="flex-1 py-3.5 bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold rounded-xl text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                                        >
                                            {loading ? 'Dispatched USSD Prompt...' : `Authorize & Pay TZS ${Number(stay.total_minor / 100).toLocaleString()}`}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        ) : (
                            /* Step 3: Real-Time Handset M-Pesa PIN Confirmation */
                            <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-6">
                                <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                                    <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
                                        <span className="w-6 h-6 rounded-full bg-[#1E3A5F] text-[#D4AF37] text-xs flex items-center justify-center font-black">3</span>
                                        <span>Thibitisha Malipo ya M-Pesa (Enter Handset PIN)</span>
                                    </h2>
                                    <span className="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full flex items-center gap-1.5 animate-pulse">
                                        <Radio className="w-3.5 h-3.5 text-emerald-600" />
                                        <span>USSD Prompt Imetumwa ({pinCountdown}s)</span>
                                    </span>
                                </div>

                                {pinError && (
                                    <div className="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2">
                                        <AlertCircle className="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                                        <div>
                                            <p className="font-bold">Hitilafu ya Uthibitisho wa PIN</p>
                                            <p>{pinError}</p>
                                        </div>
                                    </div>
                                )}

                                {isConfirmed ? (
                                    <div className="py-12 flex flex-col items-center justify-center text-center space-y-3">
                                        <div className="w-16 h-16 rounded-full bg-emerald-100 border-2 border-emerald-500 flex items-center justify-center text-emerald-600 animate-bounce">
                                            <CheckCircle className="w-9 h-9" />
                                        </div>
                                        <h3 className="text-xl font-black text-slate-900">PIN Imethibitishwa! Malipo Yamekamilika!</h3>
                                        <p className="text-xs text-slate-500 max-w-sm">
                                            Mfumo unaandaa vocha rasmi ya safari yako. Tafadhali subiri kidogo...
                                        </p>
                                    </div>
                                ) : (
                                    <div className="space-y-6">
                                        {/* Handset Prompt Mockup */}
                                        <div className="max-w-md mx-auto rounded-3xl bg-slate-900 text-white p-6 shadow-2xl border-4 border-slate-800 relative">
                                            <div className="w-12 h-1 bg-slate-700 rounded-full mx-auto mb-4" />
                                            
                                            <div className="bg-slate-800/90 rounded-2xl p-5 border border-slate-700 text-center space-y-4">
                                                <div className="flex items-center justify-center gap-2">
                                                    <span className="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping" />
                                                    <span className="text-xs font-black tracking-widest uppercase text-emerald-400">
                                                        {paymentMethod.toUpperCase()} USSD PUSH PROMPT
                                                    </span>
                                                </div>

                                                <div className="py-2.5 border-y border-slate-700/80">
                                                    <p className="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Lipa Kwa (Merchant):</p>
                                                    <p className="font-bold text-sm text-white">THE INNS / HAULA COLLECTION</p>
                                                    <p className="text-[11px] text-amber-400 font-medium mt-0.5">{hotel.title}</p>
                                                </div>

                                                <div className="space-y-1">
                                                    <span className="text-[11px] text-slate-400">Kiasi Kinachokatwa:</span>
                                                    <div className="text-2xl font-black text-emerald-400 tracking-tight">
                                                        TZS {Number(stay.total_minor / 100).toLocaleString()}
                                                    </div>
                                                    <span className="text-[11px] text-slate-300 block font-mono">
                                                        Namba: {pinPromptData?.customer_phone || paymentPhone || phone}
                                                    </span>
                                                </div>

                                                <form onSubmit={handleVerifyPin} className="space-y-3 pt-2">
                                                    <label className="block text-xs font-bold text-slate-300">
                                                        Weka PIN ya M-Pesa kukamilisha malipo:
                                                    </label>
                                                    <div className="relative max-w-xs mx-auto">
                                                        <KeyRound className="w-4 h-4 text-slate-400 absolute left-3 top-3" />
                                                        <input 
                                                            type="password"
                                                            maxLength={6}
                                                            autoFocus
                                                            value={enteredPin}
                                                            onChange={(e) => setEnteredPin(e.target.value.replace(/\D/g, ''))}
                                                            placeholder="Weka tarakimu 4 za PIN"
                                                            className="w-full bg-slate-900 border border-slate-600 rounded-xl py-2.5 pl-10 pr-4 text-center font-mono text-base tracking-widest text-emerald-300 placeholder:text-slate-600 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                                                        />
                                                    </div>

                                                    <div className="pt-2 flex flex-col gap-2">
                                                        <button
                                                            type="submit"
                                                            disabled={verifyingPin}
                                                            className="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                                                        >
                                                            {verifyingPin ? 'Inathibitisha PIN...' : 'Thibitisha Malipo (Confirm M-Pesa PIN)'}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={handleCancelPrompt}
                                                            className="w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white font-semibold text-xs rounded-xl transition cursor-pointer"
                                                        >
                                                            Ghairi Muamala (Cancel)
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>

                                            <p className="text-[10px] text-center text-slate-500 mt-4 flex items-center justify-center gap-1">
                                                <Lock className="w-3 h-3 text-emerald-500" />
                                                <span>Uthibitisho salama wa Vodacom M-Pesa OpenAPI</span>
                                            </p>
                                        </div>

                                        {/* Handset Instructions */}
                                        <div className="bg-slate-50 rounded-2xl p-4 border border-slate-200 space-y-2 text-xs text-slate-600">
                                            <p className="font-bold text-slate-800 flex items-center gap-1.5">
                                                <Smartphone className="w-4 h-4 text-indigo-600" />
                                                <span>Maelekezo ya Kuingiza PIN Kwenye Simu:</span>
                                            </p>
                                            <ol className="list-decimal list-inside space-y-1.5 text-[11px] leading-relaxed text-slate-600 pl-1">
                                                <li>Kagua simu yako namba <strong className="text-slate-800">{pinPromptData?.customer_phone || paymentPhone || phone}</strong> — ujumbe wa USSD umetumwa papo hapo.</li>
                                                <li>Ingiza tarakimu za <strong>PIN</strong> yako ya M-Pesa kwenye simu ili kuruhusu makato ya <strong>TZS {Number(stay.total_minor / 100).toLocaleString()}</strong>.</li>
                                                <li>Au tumia kisanduku cha PIN hapo juu na ubonyeze <strong>"Thibitisha Malipo (Confirm M-Pesa PIN)"</strong>.</li>
                                                <li>Mfumo unakagua kila sekunde 2.5 — mara PIN ikithibitishwa, utahamishwa kiotomatiki kwenye ukurasa wa vocha rasmi ya safari.</li>
                                            </ol>
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Right 1 Col: Booking Summary & Transparency Ledger */}
                    <div className="space-y-6">
                        <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <h3 className="font-bold text-slate-900 text-base">Booking Summary</h3>

                            {/* Property preview */}
                            <div className="flex gap-3 pb-3 border-b border-slate-100">
                                <img 
                                    src={hotel.photos[0] || 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=300'} 
                                    alt={hotel.title} 
                                    className="w-16 h-16 rounded-xl object-cover"
                                />
                                <div>
                                    <h4 className="font-bold text-sm text-slate-900 leading-tight">{hotel.title}</h4>
                                    <span className="text-xs text-slate-500">{hotel.destination}, Tanzania</span>
                                    <span className="block text-[11px] font-semibold text-indigo-600 mt-0.5">{roomType.name}</span>
                                </div>
                            </div>

                            {/* Dates details */}
                            <div className="space-y-2 text-xs text-slate-600">
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Check-in:</span>
                                    <span className="font-bold text-slate-800">{stay.check_in} (from 14:00)</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Check-out:</span>
                                    <span className="font-bold text-slate-800">{stay.check_out} (until 10:00)</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Duration:</span>
                                    <span className="font-bold text-slate-800">{stay.nights} night(s)</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Rooms:</span>
                                    <span className="font-bold text-slate-800">{stay.rooms_count} Room</span>
                                </div>
                            </div>

                            {/* Breakdown table */}
                            <div className="pt-3 border-t border-slate-100 space-y-2 text-xs">
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Room Rate ({stay.nights} night(s)):</span>
                                    <span className="font-semibold text-slate-800">TZS {Number(stay.total_minor / 100).toLocaleString()}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Taxes & Fees:</span>
                                    <span className="font-semibold text-emerald-600">Included (0.00)</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-500">Marketplace Service Fee:</span>
                                    <span className="font-semibold text-emerald-600">FREE</span>
                                </div>

                                <div className="pt-2 border-t border-slate-200 flex justify-between items-center text-sm font-black text-slate-900">
                                    <span>Total Payable:</span>
                                    <span className="text-lg text-indigo-600">TZS {Number(stay.total_minor / 100).toLocaleString()}</span>
                                </div>
                            </div>

                            {/* Policy notice */}
                            <div className="p-3 rounded-xl bg-amber-50 text-amber-800 text-[11px] leading-relaxed">
                                <span className="font-bold block mb-0.5">Cancellation Policy: {hotel.cancellation_policy}</span>
                                Cancellations made according to property guidelines are eligible for full automatic refunds through the Haula settlement engine.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </MarketplaceLayout>
    );
}
