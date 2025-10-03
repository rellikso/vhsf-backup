// import React, { useEffect } from 'react';
// import Button from '@/Components/Button';
// import Guest from '@/Layouts/Guest';
// import Input from '@/Components/Input';
// import Label from '@/Components/Label';
// import ValidationErrors from '@/Components/ValidationErrors';
// import { Head, useForm } from '@inertiajs/inertia-react';

// export default function ResetPassword({ token, email }) {
//     const { data, setData, post, processing, errors, reset } = useForm({
//         token: token,
//         email: email,
//         password: '',
//         password_confirmation: '',
//     });

//     useEffect(() => {
//         return () => {
//             reset('password', 'password_confirmation');
//         };
//     }, []);

//     const onHandleChange = (event) => {
//         setData(event.target.name, event.target.value);
//     };

//     const submit = (e) => {
//         e.preventDefault();

//         post(route('password.update'));
//     };

//     return (
//         <Guest>
//             <Head title="Reset Password" />

//             <ValidationErrors errors={errors} />

//             <form onSubmit={submit}>
//                 <div>
//                     <Label forInput="email" value="Email" />

//                     <Input
//                         type="email"
//                         name="email"
//                         value={data.email}
//                         className="mt-1 block w-full"
//                         autoComplete="username"
//                         handleChange={onHandleChange}
//                     />
//                 </div>

//                 <div className="mt-4">
//                     <Label forInput="password" value="Password" />

//                     <Input
//                         type="password"
//                         name="password"
//                         value={data.password}
//                         className="mt-1 block w-full"
//                         autoComplete="new-password"
//                         isFocused={true}
//                         handleChange={onHandleChange}
//                     />
//                 </div>

//                 <div className="mt-4">
//                     <Label forInput="password_confirmation" value="Confirm Password" />

//                     <Input
//                         type="password"
//                         name="password_confirmation"
//                         value={data.password_confirmation}
//                         className="mt-1 block w-full"
//                         autoComplete="new-password"
//                         handleChange={onHandleChange}
//                     />
//                 </div>

//                 <div className="flex items-center justify-end mt-4">
//                     <Button className="ml-4" processing={processing}>
//                         Reset Password
//                     </Button>
//                 </div>
//             </form>
//         </Guest>
//     );
// }

import { useEffect, useRef } from "react";
import { Head, useForm } from "@inertiajs/react";
import styled from "styled-components";
import Guest from "@/Layouts/Guest";
import ValidationErrors from "@/Components/ValidationErrors";
import { PasswordMatch } from "../../../scripts/";

const Label = styled.label`
  display: block;
  color: #ffffff;
  font-size: 16px;
  line-height: 24px;
  font-weight: 600;
`;

const Input = styled.input`
  width: 100%;
  height: 48px;
  margin-top: 8px;
  margin-bottom: 16px;
  background-color: transparent;
  border: 1px solid #35363e;
  border-radius: 8px;
  padding: 0 16px;
  font-size: 16px;
  line-height: 24px;
  color: #ffffff;
`;

export default function ResetPassword({ token, email }) {
  /*const csrfToken = document.querySelector("meta[name='csrf-token']").content;
  const { data, setData } = useState({
    token: token,
    email: email,
    password: '',
    password_confirmation: '',
  });*/

  const { data, setData, post, processing, errors, reset } = useForm({
    token: token,
    email: email,
    password: "",
    password_confirmation: "",
  });

  const input = useRef();

  // useEffect(() => {
  //   return () => {
  //     reset('password', 'password_confirmation');
  //   };
  // }, []);

  const onHandleChange = (event) => {
    setData({ ...data, [event.target.name]: event.target.value });

    new PasswordMatch("#password", "#password_confirmation");
  };

  // const submit = (e) => {
  //   e.preventDefault();

  //   post(route("password.update"));
  // };

  useEffect(() => {
    input.current.focus();
  }, []);

  return (
    <Guest>
      <Head title="Reset Password" />

      <div class="w-full flex justify-center items-center relative">
        <img src={`${assets_url}/images/logo-main.svg`} alt="logo" />
        <a
          className="w-5 h-5 flex justify-center items-center absolute right-0"
          href="/"
        >
          <img src={`${assets_url}/images/cross-small.svg`} alt="cross" />
        </a>
      </div>

      {<ValidationErrors errors={errors} />}

      <h1 className="text-white text-center font-normal text-[24px] leading-[28px] mt-8">
        Reset password
      </h1>

      <form className="w-full mt-6" method="POST" action="/reset-password">
        <input type="hidden" name="token" value={data.token} />
        {/* <Label forInput="email">Email</Label>
        <Input
          type="email"
          name="email"
          value={data.email}
          autoComplete="username"
          onChange={onHandleChange}
          ref={input}
          required
        /> */}

        <Input type="hidden" name="email" value={data.email} required />

        <Label forInput="password">New password</Label>
        <Input
          id="password"
          type="password"
          name="password"
          value={data.password}
          autoComplete="new-password"
          onChange={onHandleChange}
          ref={input}
          minLength="8"
          required
        />

        <Label forInput="password_confirmation">Confirm new password</Label>
        <Input
          id="password_confirmation"
          type="password"
          name="password_confirmation"
          value={data.password_confirmation}
          autoComplete="new-password"
          onChange={onHandleChange}
          minLength="8"
          required
        />

        <button
          className="reset-password__save block w-full py-3 px-4 rounded-lg font-semibold text-[#080a1c] text-base cursor-pointer border-0 mt-2 bg-[#5ef2e3]"
          type="submit"
          style={{
            boxShadow:
              "0px 4px 8px rgba(0, 0, 0, 0.1), 0px 4px 24px rgba(94, 242, 227, 0.1)",
          }}
        >
          Reset password
        </button>
      </form>
    </Guest>
  );
}
