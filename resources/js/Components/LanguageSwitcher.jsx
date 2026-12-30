import React from 'react';
import { useLanguage } from '@/hooks/useLanguage';

export default function LanguageSwitcher() {
    const { lang, setLang } = useLanguage();

    return (
        <div className="flex items-center">
            <div className="flex bg-[#043952] border border-gray-600 rounded-full p-1 gap-1">
                <button
                    type="button"
                    onClick={() => setLang('id')}
                    className={`px-3 py-1 rounded-full text-xs font-bold transition-all duration-200 ${
                        lang === 'id'
                            ? 'bg-[#063D56] text-white shadow-sm border border-gray-500'
                            : 'text-gray-400 hover:text-gray-200'
                    }`}
                >
                    ID
                </button>
                <button
                    type="button"
                    onClick={() => setLang('en')}
                    className={`px-3 py-1 rounded-full text-xs font-bold transition-all duration-200 ${
                        lang === 'en'
                            ? 'bg-[#063D56] text-white shadow-sm border border-gray-500'
                            : 'text-gray-400 hover:text-gray-200'
                    }`}
                >
                    EN
                </button>
            </div>
        </div>
    );
}
