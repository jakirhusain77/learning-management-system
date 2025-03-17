                            @include('emails.includes.header')


                            <tr>
                                <td>
                                    <table width="100%" bgcolor="#F8F8F8" border="0" cellspacing="0"
                                        cellpadding="0">
                                        <tbody>
                                            <tr>
                                                <td width="50" class="em_hide">&nbsp;</td>
                                                <td valign="top" class="em_side_space">
                                                    <table width="100%" border="0" cellspacing="0"
                                                        cellpadding="0">

                                                        <tbody>
                                                            <tr>
                                                                <td height="45"
                                                                    style="line-height:1px;font-size:1px;">
                                                                    &nbsp;</td>
                                                            </tr>



                                                            <tr>
                                                                <td class="nopad"
                                                                    style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:left;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                                    Dear <span style="font-weight:700; color: red;">
                                                                        @if(isset($full_name))
                                                                            {{ $full_name }}
                                                                        @endif,</span><br><br>
                                                                    We are thrilled to have you join us at LawSikho. A hearty congratulations on your successful registration!<br><br>

                                                                    We are committed to ensuring your smooth transition into our system. Our representative will contact you shortly for a personalised onboarding experience. If you're outside India, no worries! We will schedule a G-Meet/Zoom meeting for your convenience. This call or meeting is essential to tailor our services for your success.
                                                                    <br><br>
                                                                    Once onboarded, you will gain access to a treasure trove of study materials, assignments, and feedback through Student Portal.
                                                                    Now, let's get you started on your educational journey:
                                                                    <br><br>
                                                                    Your LawSikho Student Portal:<br>
                                                                    <span style="font-weight: 700;">URL:</span> <a href="https://myassignments.lawsikho.in/">https://myassignments.lawsikho.in/</a><br>
                                                                    <span style="font-weight: 700;">Username:</span>
                                                                     {{$email}}<br>
                                                                     {{-- <?php if($password === 'Y') {?> --}}
                                                                      {{-- <span style="font-weight: 700;">Password:</span> Please use old password to login!<br /> --}}
                                                                    {{-- <?php }else{ ?> --}}
                                                                      <span style="font-weight: 700;">Password:</span> {{ $password }}<br />
                                                                    {{-- <?php } ?> --}}
                                                                    
                                                                    <br><br>
                                                                    From live classes to placement opportunities, all information resides under one roof - your student portal. We advise saving this email for future reference.
                                                                    <br><br>
                                                                    <span style="font-weight: 700;">What's Next?</span><br><br>
                                                                    <strong>Step 1:</strong> Familiarise yourself with the portal. This will be your go-to place for course-related matters.
                                                                    <br><br>
                                                                    <strong>Step 2:</strong> Fill out the Enrollment Form (15 mins approx.). This helps us customise our services to your needs.
                                                                    <br><br>
                                                                    <strong>Step 3:</strong> Download the LawSikho App on Android & App Store or bookmark our homepage on your browser.
                                                                    <br><br>
                                                                    Android App- <a href="https://play.google.com/store/apps/details?id=com.learnyst.law_sikho">https://play.google.com/store/apps/details?id=com.learnyst.law_sikho</a><br><br>
                                                                    iOS App- <a href="https://apps.apple.com/app/lawsikho/id1132005948">https://apps.apple.com/app/lawsikho/id1132005948</a>
                                                                    <br><br>
                                                                    Keep an eye on your portal daily, even though we will send you reminders through email, WhatsApp, and push notifications.
                                                                    <br><br>
                                                                    For a visual guide to navigating your student portal, watch this <a href="https://www.youtube.com/playlist?list=PLj3Gxy-r4yBW31nMQa9I_65qLSUu_uhX9" target="_blank">https://www.youtube.com/playlist?list=PLj3Gxy-r4yBW31nMQa9I_65qLSUu_uhX9</a>.
                                                                    <br><br>
                                                                    In case of any hiccups, email us at <a href="mailto:support@lawsikho.in">support@lawsikho.in</a> with the subject line "Help me navigate the portal", and we'll arrange a call to guide you.
                                                                    <br><br>
                                                                    For any general queries, technical troubleshooting, or issues related to hard copies, reach out to our support team at <a href="mailto:support@lawsikho.in">support@lawsikho.in</a> or call <a href="tel:+91 80474 86192">+91 80474 86192</a>. We aim to get back to you within 24 hours.
                                                                    <br><br>
                                                                    We are excited to be part of your academic journey. Here's to a fruitful and exciting learning experience!
                                                                    <br><br>
                                                                    Best Regards,<br>
                                                                    Yash Vijayvargiya<br>
                                                                    Director of Upskilling & Foreign Bar Prep, LawSikho <br>
                                                                    <a href="mailto:yash@lawsikho.in">yash@lawsikho.in</a><br>
                                                                    

                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td height="12"
                                                                    style="line-height:1px;font-size:1px;">
                                                                    &nbsp;</td>
                                                            </tr>
                                                            


                                                            <tr>
                                                                <td height="20"
                                                                    style="line-height:1px;font-size:1px;">
                                                                    &nbsp;</td>
                                                            </tr>

                                                            



                                                            






                                                            <tr>
                                                                <td height="50"
                                                                    style="line-height:1px;font-size:1px;">
                                                                    &nbsp;</td>
                                                            </tr>


                                                        </tbody>
                                                    </table>
                                                </td>
                                                
                                                <td width="50" class="em_hide">&nbsp;</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>


                            @include('emails.includes.footer')
                            </tbody>
                        </table>
                    </td>
                </tr>


                <tr>
                    <td height="10" style="line-height:1px;font-size:1px;">&nbsp;</td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>

<div style="display:none; white-space:nowrap; font:20px courier; color:#ffffff; background-color:#ffffff;">- - - - -
    - - - - - - - - - - - - - - - - - -
</div>


</body>

</html>
