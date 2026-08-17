import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import LanguageDetector from 'i18next-browser-languagedetector';

import en from './locales/en.json';
import ru from './locales/ru.json';

const resources = {
  en: { translation: en },
  ru: { translation: ru },
};

i18n
  .use(LanguageDetector) // Автоопределение языка по браузеру
  .use(initReactI18next)
  .init({
    resources,
    fallbackLng: 'en', // Язык по умолчанию, если язык браузера неизвестен
    interpolation: {
      escapeValue: false, // React уже защищает от XSS
    },
    detection: {
      order: ['navigator', 'htmlTag', 'path', 'subdomain'],
      caches: ['localStorage', 'cookie'], // Запоминаем выбор пользователя
    }
  });

export default i18n;
