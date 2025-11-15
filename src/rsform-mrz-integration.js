/**
 * RSForm MRZ Scanner Integration
 *
 * This module provides integration between RSForm and the mrz-scanner library
 * to extract passport information from scanned documents.
 *
 * @version 1.0.0
 * @license AGPL-3.0
 */

(function(window) {
  'use strict';

  /**
   * RSForm MRZ Scanner Integration Class
   */
  class RSFormMRZScanner {
    constructor(options = {}) {
      this.options = {
        debug: options.debug || false,
        onProgress: options.onProgress || null,
        onSuccess: options.onSuccess || null,
        onError: options.onError || null,
        workerScriptPath: options.workerScriptPath || 'js/mrz-worker.bundle-min-wrapped.js',
        autoPopulateFields: options.autoPopulateFields !== false // true by default
      };

      this.worker = null;
      this.initWorker();
    }

    /**
     * Initialize the Web Worker for MRZ processing
     */
    initWorker() {
      if (typeof Worker === 'undefined') {
        console.error('Web Workers are not supported in this browser');
        return;
      }

      // The worker is loaded from the external script
      // We'll use the detectAndParseMrz function from the demo
      if (this.options.debug) {
        console.log('RSFormMRZScanner initialized');
      }
    }

    /**
     * Process an image file and extract MRZ data
     *
     * @param {File} file - The image file to process
     * @returns {Promise} Promise that resolves with the parsed MRZ data
     */
    async processImage(file) {
      return new Promise((resolve, reject) => {
        if (!file) {
          reject(new Error('No file provided'));
          return;
        }

        const reader = new FileReader();

        reader.onload = async (e) => {
          try {
            const imageData = e.target.result;

            if (this.options.onProgress) {
              this.options.onProgress('loading');
            }

            // Use the global detectAndParseMrz function from mrz-scanner
            if (typeof detectAndParseMrz !== 'function') {
              throw new Error('mrz-scanner library not loaded. Make sure to include the required scripts.');
            }

            const result = await detectAndParseMrz(
              imageData,
              null,
              this.options.onProgress
            );

            if (result.error) {
              if (this.options.onError) {
                this.options.onError(result.error);
              }
              reject(result.error);
            } else {
              if (this.options.onSuccess) {
                this.options.onSuccess(result);
              }
              resolve(result);
            }
          } catch (error) {
            if (this.options.onError) {
              this.options.onError(error);
            }
            reject(error);
          }
        };

        reader.onerror = (error) => {
          if (this.options.onError) {
            this.options.onError(error);
          }
          reject(error);
        };

        reader.readAsDataURL(file);
      });
    }

    /**
     * Map MRZ data to RSForm field mapping
     *
     * @param {Object} mrzData - The parsed MRZ data
     * @param {Object} fieldMapping - Mapping of MRZ fields to RSForm field names
     * @returns {Object} Object with RSForm field names as keys and values
     */
    mapToRSFormFields(mrzData, fieldMapping = {}) {
      const defaultMapping = {
        documentNumber: 'passport_number',
        firstName: 'first_name',
        lastName: 'last_name',
        nationality: 'nationality',
        birthDate: 'date_of_birth',
        sex: 'gender',
        expirationDate: 'expiry_date',
        issueDate: 'issue_date'
      };

      const mapping = { ...defaultMapping, ...fieldMapping };
      const formData = {};

      if (!mrzData || !mrzData.fields) {
        return formData;
      }

      Object.keys(mapping).forEach(mrzField => {
        const rsFormField = mapping[mrzField];
        if (mrzData.fields[mrzField]) {
          formData[rsFormField] = mrzData.fields[mrzField];
        }
      });

      return formData;
    }

    /**
     * Auto-populate RSForm fields with MRZ data
     *
     * @param {Object} mrzData - The parsed MRZ data
     * @param {Object} fieldMapping - Optional custom field mapping
     */
    populateRSForm(mrzData, fieldMapping = {}) {
      const formData = this.mapToRSFormFields(mrzData, fieldMapping);

      Object.keys(formData).forEach(fieldName => {
        // Try to find the field by name attribute
        let field = document.querySelector(`[name="${fieldName}"]`);

        // If not found, try by ID
        if (!field) {
          field = document.getElementById(fieldName);
        }

        if (field) {
          field.value = formData[fieldName];

          // Trigger change event for any listeners
          const event = new Event('change', { bubbles: true });
          field.dispatchEvent(event);

          if (this.options.debug) {
            console.log(`Populated field ${fieldName} with value: ${formData[fieldName]}`);
          }
        } else if (this.options.debug) {
          console.warn(`Field ${fieldName} not found in form`);
        }
      });
    }

    /**
     * Attach to an RSForm file input
     *
     * @param {string|HTMLElement} fileInputSelector - CSS selector or HTMLElement for the file input
     * @param {Object} fieldMapping - Optional custom field mapping
     */
    attachToFileInput(fileInputSelector, fieldMapping = {}) {
      const fileInput = typeof fileInputSelector === 'string'
        ? document.querySelector(fileInputSelector)
        : fileInputSelector;

      if (!fileInput) {
        console.error('File input not found:', fileInputSelector);
        return;
      }

      fileInput.addEventListener('change', async (e) => {
        const file = e.target.files[0];
        if (!file) return;

        try {
          const result = await this.processImage(file);

          if (this.options.autoPopulateFields && result.parsed) {
            this.populateRSForm(result.parsed, fieldMapping);
          }

          if (this.options.debug) {
            console.log('MRZ Data extracted:', result);
          }
        } catch (error) {
          console.error('Error processing passport image:', error);
        }
      });

      if (this.options.debug) {
        console.log('Attached to file input:', fileInput);
      }
    }
  }

  // Export to global scope
  window.RSFormMRZScanner = RSFormMRZScanner;

})(window);
