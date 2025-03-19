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
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td class="nopad"
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:left;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                            Dear Learner,
                                                            <br>
                                                            <br>

                                                            Greetings from LawSikho!!
                                                            <br>
                                                            <br>
                                                            Your assigned Performance Coach is {{ $pc->full_name }}.
                                                            He/She
                                                            will reach
                                                            out to you at the earliest possible.
                                                            <br>
                                                            <br>

                                                            Please feel free to book a 1 on 1 call from <b>Student
                                                                Portal >
                                                                Performance Coach > “Book an 1 on 1 call”</b> button.
                                                            <br>
                                                            <br>
                                                            (You can book a slot according to your preferred time.)

                                                            <br>
                                                            <br>

                                                            You can also reach out to your assigned Performance Coach on
                                                            this Email Id:-
                                                            {{ $pc->email }}, please keep in cc mentorships@lawsikho.in


                                                            <br>
                                                            <br>
                                                            Regards,
                                                            <br>
                                                            Performance Coaching Team

                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td height="20"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td height="50"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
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
