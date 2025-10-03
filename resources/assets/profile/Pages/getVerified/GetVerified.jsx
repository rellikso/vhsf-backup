import { useState, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import Authenticated from '@/Layouts/Authenticated';
import InputFile from '@/Components/InputFile';
import Message from '@/Components/Message';
import Title from '@/Components/Title';
import CustomButton from '@/Components/CustomButton';

export default function Dashboard(props) {
  const [messageTop, setMessageTop] = useState('-100%');
  const [messageText, setMessageText] = useState('');
  const [text, setText] = useState(
    'Maximum size of 2MB, PDF, JPG or PNG file format.'
  );
  const [failed, setFailed] = useState(false);
  const [verified, setVerified] = useState({
    file: null
  });

  function checkingFile(file) {
    if (file) {
      const size = file.size;

      if (
        file.type !== 'application/pdf' &&
        file.type !== 'image/jpeg' &&
        file.type !== 'image/png' &&
        file.type !== 'image/jpg'
      ) {
        const startText = text;

        setText('Wrong file extension...');
        setFailed(true);

        setTimeout(() => {
          setText(startText);
          setFailed(false);
        }, 3000);
      } else if (size > 2097152) {
        const startText = text;

        setText('File size too large...');
        setFailed(true);

        setTimeout(() => {
          setText(startText);
          setFailed(false);
        }, 3000);
      } else {
        let name = file.name;

        if (name.length > 30) {
          name =
            name.slice(0, name.length - 4).slice(0, 24) +
            '...' +
            name.split('.')[name.split('.').length - 1];
        }

        setVerified({ file: file });
        setText(name);
        setFailed(false);
      }
    }
  }

  function handleChangeVerified(e) {
    if (e.target.tagName !== 'INPUT') {
      checkingFile(e.dataTransfer.files[0]);
    } else {
      checkingFile(e.target.files[0]);
    }

    e.target.value = '';
  }

  function handleSubmitVerified(e) {
    e.preventDefault();
    router.post('/account/get-verified', verified, {
      method: 'put'
    });
  }

  function defaultDND(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  function handleDrop(e) {
    e.preventDefault();
    e.stopPropagation();

    handleChangeVerified(e);
  }

  useEffect(() => {
    if (Object.values(props.errors)[0]) {
      setMessageTop('88px');
      setMessageText(Object.values(props.errors)[0]);
      const messageCounter = setTimeout(() => {
        setMessageTop('-100%');
        clearTimeout(messageCounter);
      }, 5000);
    }
  }, [props]);

  return (
    <Authenticated auth={props.auth} errors={props.errors}>
      <Head title="Account" />

      <Message text={messageText} style="success" top={messageTop} />

      <section className="get-verified w-full max-w-[672px] m-auto pt-8 pb-24 relative px-4">
        <Title text="Get verified" />
        <p
          className="get-verified__description text-white leading-[22px] mt-6"
          style={{ color: '#c4bfd0' }}
        >
          In order to be eligible to get verified you need to verify your
          identity and age.
          <br></br>
          To complete your identity verification, please upload your ID.
        </p>
        <form
          className="get-verified__form mt-6"
          onSubmit={handleSubmitVerified}
        >
          <div className="get-verified__upload-wrapper w-full h-auto">
            <label
              className="get-verified__upload block w-full h-[297px] rounded-lg flex justify-center items-center flex-col cursor-pointer px-4"
              htmlFor="verified"
              style={{
                border: '1px solid #35363e'
              }}
              onDragEnter={defaultDND}
              onDragOver={defaultDND}
              onDragLeave={defaultDND}
              onDrop={handleDrop}
            >
              <img src={`${assets_url}/images/upload.svg`} alt="upload" />
              <span className="text-white text-sm mt-6">Upload ID</span>
              {failed ? (
                <span className="text-[#BD1125] text-sm mt-2 text-center">
                  {text}
                </span>
              ) : (
                <span className="text-[#c4bfd0] text-sm mt-2 text-center">
                  {text}
                </span>
              )}
              <span className="get-verified__upload-button block py-3 px-4 rounded-lg font-semibold text-white text-base text-center bg-[#262836] mt-[22px]">
                Select file
              </span>
            </label>
            <InputFile
              id="verified"
              name="verified"
              handleChange={handleChangeVerified}
              accept="application/pdf, image/jpeg, image/jpg, image/png"
              style={{ height: '32px' }}
            />
          </div>
          <CustomButton text="Send request" type="submit" />
        </form>
      </section>
    </Authenticated>
  );
}
