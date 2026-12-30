import React, { createContext, useState, useEffect } from 'react';
import { id } from '../locales/id';
import { en } from '../locales/en';

export const LanguageContext = createContext();

const translations = { id, en };

export function LanguageProvider({ children }) {
    const [lang, setLang] = useState(() => {
        const saved = localStorage.getItem('app_lang');
        return saved === 'en' ? 'en' : 'id';
    });

    useEffect(() => {
        localStorage.setItem('app_lang', lang);
    }, [lang]);

    const toggleLanguage = () => {
        setLang((prev) => (prev === 'id' ? 'en' : 'id'));
    };

    const t = (key) => {
        return translations[lang]?.[key] || key;
    };

    return (
        <LanguageContext.Provider value={{ lang, setLang, toggleLanguage, t }}>
            {children}
        </LanguageContext.Provider>
    );
}
